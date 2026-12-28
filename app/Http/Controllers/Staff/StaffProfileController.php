<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use App\Services\AccountService;
use App\Services\AuditLogger;
use App\Services\Staff\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class StaffProfileController extends Controller
{
    public function index(Request $request): View
    {
        $staff = Staff::query()
            ->when($request->user()->hasRole('teacher'), fn ($q) => $q->where('user_id', $request->user()->id))
            ->when($request->string('q')->toString(), function ($q, $term): void {
                $q->where(function ($inner) use ($term): void {
                    $inner->where('employee_code', 'like', "%{$term}%")
                        ->orWhere('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%");
                });
            })
            ->when($request->string('status')->toString(), fn ($q, $status) => $q->where('status', $status))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('staff.profiles.index', compact('staff'));
    }

    public function create(): View
    {
        return view('staff.profiles.create');
    }

    public function store(Request $request, StaffService $staffService): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'gender' => ['nullable', 'string', 'max:20'],
            'date_of_birth' => ['nullable', 'date'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120'],
            'designation' => ['nullable', 'string', 'max:80'],
            'department' => ['nullable', 'string', 'max:80'],
            'joining_date' => ['nullable', 'date'],
            'employment_type' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string'],
            'qualifications' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ]);

        try {
            $staff = $staffService->createDraft($data, $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('staff.profiles.show', $staff)->with('success', 'Staff draft created.');
    }

    public function show(Staff $staff): View
    {
        abort_if(auth()->user()->hasRole('teacher') && (int) $staff->user_id !== (int) auth()->id(), 403);

        $staff->load(['documents', 'approvalRequest', 'activeSalaryStructure', 'leaveBalances', 'user']);

        return view('staff.profiles.show', compact('staff'));
    }

    public function edit(Staff $staff): View
    {
        abort_unless(in_array($staff->status, [Staff::STATUS_DRAFT, Staff::STATUS_APPOINTED], true), 403);

        return view('staff.profiles.edit', compact('staff'));
    }

    public function update(Request $request, Staff $staff, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless(in_array($staff->status, [Staff::STATUS_DRAFT, Staff::STATUS_APPOINTED], true), 403);

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'middle_name' => ['nullable', 'string', 'max:80'],
            'last_name' => ['nullable', 'string', 'max:80'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120'],
            'designation' => ['nullable', 'string', 'max:80'],
            'department' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string'],
            'qualifications' => ['nullable', 'string'],
        ]);

        $old = $staff->only(array_keys($data));
        $staff->update($data);

        $auditLogger->log('staff', 'profile.update', $staff, $old, $staff->fresh()->only(array_keys($old)));

        return redirect()->route('staff.profiles.show', $staff)->with('success', 'Staff profile updated.');
    }

    public function submit(Staff $staff, StaffService $staffService, Request $request): RedirectResponse
    {
        try {
            $staffService->submitForVerify($staff, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Submitted for principal verification.');
    }

    public function verify(Staff $staff, StaffService $staffService, Request $request): RedirectResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;

        try {
            $staffService->verify($staff, $request->user(), $note);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Verified — awaiting management appointment.');
    }

    public function recommend(Staff $staff, StaffService $staffService, Request $request): RedirectResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;

        try {
            $staffService->recommend($staff, $request->user(), $note);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Recommended for management approval.');
    }

    public function approve(Staff $staff, StaffService $staffService, Request $request): RedirectResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;

        try {
            $staffService->approveAppointment($staff, $request->user(), $note);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Staff appointed.');
    }

    public function archive(Staff $staff, StaffService $staffService, Request $request): RedirectResponse
    {
        try {
            $staffService->archive($staff, $request->user());
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return redirect()->route('staff.profiles.index')->with('success', 'Staff archived.');
    }

    /** Gives an appointed member of staff their own sign-in, or links an existing one. */
    public function createLogin(Request $request, Staff $staff, AccountService $accounts, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($staff->status === Staff::STATUS_APPOINTED, 403);

        if ($staff->user_id) {
            return back()->with('error', 'This person already has a sign-in.');
        }

        $data = $request->validate([
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'role' => ['required', 'in:principal,teacher,accountant,office,it'],
        ]);

        $user = User::query()->create([
            'name' => $staff->fullName(),
            'email' => $data['email'],
            'phone' => $staff->phone,
            'role_id' => Role::query()->where('code', $data['role'])->value('id'),
            'password' => str()->random(40),
            'is_active' => true,
            'locale' => 'en',
        ]);
        $staff->update(['user_id' => $user->id]);
        $auditLogger->log('users', 'create', $user, null, ['staff_id' => $staff->id, 'role' => $data['role']]);

        return back()->with('success', 'Sign-in created for '.$user->email)->with('temporary_password', $accounts->issueTemporaryPassword($user));
    }

    public function storeDocument(Request $request, Staff $staff, StaffService $staffService): RedirectResponse
    {
        $data = $request->validate([
            'doc_type' => ['required', 'string', 'max:60'],
            'title' => ['nullable', 'string', 'max:120'],
            'file' => ['required', 'file', 'max:5120'],
        ]);

        try {
            $staffService->uploadDocument($staff, $data['file'], $data['doc_type'], $request->user(), $data['title'] ?? null);
        } catch (\InvalidArgumentException|RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Document uploaded.');
    }
}
