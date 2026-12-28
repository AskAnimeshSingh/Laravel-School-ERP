<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AccountService;
use App\Services\AuditLogger;
use App\Services\SidebarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private AccountService $accounts, private AuditLogger $auditLogger) {}

    public function index(Request $request): View
    {
        $users = User::query()
            ->with('role')
            ->when($request->string('q')->trim()->toString(), fn ($q, $term) => $q->where(fn ($i) => $i->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%")->orWhere('phone', 'like', "%{$term}%")))
            ->when($request->integer('role_id'), fn ($q, $id) => $q->where('role_id', $id))
            ->orderBy('name')
            ->paginate(25)
            ->withQueryString();

        return view('users.index', ['users' => $users, 'roles' => Role::query()->orderBy('level')->get()]);
    }

    public function create(Request $request): View
    {
        return view('users.form', ['account' => new User, 'roles' => $this->assignableRoles($request->user()), 'permissions' => collect(), 'history' => collect()]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $user = User::query()->create($data + ['password' => str()->random(40), 'is_active' => true, 'locale' => 'en']);
        $password = $this->accounts->issueTemporaryPassword($user);
        $this->auditLogger->log('users', 'create', $user, null, $user->only(['name', 'email', 'role_id']));

        return redirect()->route('users.edit', $user)->with('success', 'Account created.')->with('temporary_password', $password);
    }

    public function edit(Request $request, User $user): View
    {
        $this->guardTarget($request->user(), $user);

        return view('users.form', [
            'account' => $user->load(['role.permissions', 'permissionOverrides']),
            'roles' => $this->assignableRoles($request->user()),
            'permissions' => $request->user()->hasPermission('permissions.manage') ? Permission::query()->orderBy('group')->orderBy('name')->get()->groupBy('group') : collect(),
            'history' => AuditLog::query()->where('module', 'auth')->where('user_id', $user->id)->latest('created_at')->limit(15)->get(),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->guardTarget($request->user(), $user);
        $data = $this->validated($request, $user);

        if ($user->is($request->user()) && (int) $data['role_id'] !== (int) $user->role_id) {
            return back()->with('error', 'You cannot change your own role.');
        }

        $old = $user->only(array_keys($data));
        $user->update($data);
        $this->forget($user);
        $this->auditLogger->log('users', 'update', $user, $old, $user->only(array_keys($data)));

        return back()->with('success', 'Account updated.');
    }

    /** Extra or withdrawn permissions for one person, on top of their role. */
    public function permissions(Request $request, User $user): RedirectResponse
    {
        $this->guardTarget($request->user(), $user);

        $data = $request->validate([
            'override' => ['array'],
            'override.*' => ['nullable', Rule::in(['allow', 'deny'])],
        ]);

        $sync = collect($data['override'] ?? [])
            ->filter()
            ->mapWithKeys(fn (string $value, $id): array => [(int) $id => ['allowed' => $value === 'allow']])
            ->all();

        $old = $user->permissionOverrides()->pluck('allowed', 'key')->all();
        $user->permissionOverrides()->sync($sync);
        $this->forget($user);
        $this->auditLogger->log('users', 'permissions', $user, $old, $user->permissionOverrides()->pluck('allowed', 'key')->all());

        return back()->with('success', 'Personal permissions saved.');
    }

    public function action(Request $request, User $user, string $action): RedirectResponse
    {
        $this->guardTarget($request->user(), $user);

        if ($user->is($request->user()) && in_array($action, ['deactivate', 'lock'], true)) {
            return back()->with('error', 'You cannot lock yourself out.');
        }

        if ($action === 'reset') {
            return back()->with('success', 'Temporary password issued.')->with('temporary_password', $this->accounts->issueTemporaryPassword($user));
        }

        match ($action) {
            'activate' => $user->forceFill(['is_active' => true])->save(),
            'deactivate' => $user->forceFill(['is_active' => false])->save(),
            'lock' => $user->forceFill(['locked_at' => now()])->save(),
            'unlock' => $user->forceFill(['locked_at' => null, 'failed_logins' => 0])->save(),
            'signout' => null,
        };

        if (in_array($action, ['deactivate', 'lock', 'signout'], true)) {
            $this->accounts->endSessions($user);
        }

        $this->auditLogger->log('users', $action, $user);

        return back()->with('success', 'Done.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role_id' => ['required', Rule::in($this->assignableRoles($request->user())->pluck('id')->all())],
        ]);
    }

    /** Only management may hand out, or touch, a management account. */
    private function assignableRoles(User $actor)
    {
        return Role::query()
            ->orderBy('level')
            ->when(! $actor->isManagement(), fn ($q) => $q->whereNotIn('code', ['management_1', 'management_2']))
            ->get();
    }

    private function guardTarget(User $actor, User $target): void
    {
        abort_if($target->isManagement() && ! $actor->isManagement(), 403, 'Only management can change management accounts.');
    }

    private function forget(User $user): void
    {
        $user->clearPermissionCache();
        app(SidebarService::class)->bumpCache();
    }
}
