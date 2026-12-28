<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\SidebarService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    /** Management always has everything; parents and students use the portal. */
    private const FIXED = ['management_1', 'management_2', 'parent', 'student'];

    public function index(): View
    {
        return view('users.roles', [
            'roles' => Role::query()->whereNotIn('code', self::FIXED)->with('permissions:id')->orderBy('level')->get(),
            'groups' => Permission::query()->orderBy('group')->orderBy('name')->get()->groupBy('group'),
        ]);
    }

    public function update(Request $request, Role $role, AuditLogger $auditLogger, SidebarService $sidebar): RedirectResponse
    {
        abort_if(in_array($role->code, self::FIXED, true), 403);

        $data = $request->validate([
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ]);

        $old = $role->permissions()->pluck('key')->sort()->values()->all();
        $role->permissions()->sync($data['permissions'] ?? []);
        User::query()->where('role_id', $role->id)->get()->each->clearPermissionCache();
        $sidebar->bumpCache();
        $auditLogger->log('users', 'role.permissions', $role, $old, $role->permissions()->pluck('key')->sort()->values()->all());

        return back()->with('success', $role->name.' permissions saved.');
    }
}
