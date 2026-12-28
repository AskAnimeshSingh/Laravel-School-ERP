<?php

namespace App\Http\Controllers\Staff;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\Staff;
use App\Services\Staff\LeaveService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class LeaveController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $leaves = LeaveRequest::query()
            ->with(['staff', 'approvalRequest'])
            ->when(! $user->hasPermission('staff.leave.approve'), fn ($q) => $q->where(fn ($i) => $i->where('user_id', $user->id)->orWhereHas('staff', fn ($s) => $s->where('user_id', $user->id))))
            ->latest()
            ->paginate(25);

        return view('staff.leave.index', compact('leaves'));
    }

    public function create(Request $request): View
    {
        $staffList = Staff::query()->appointed()
            ->when(! $this->mayFileForOthers($request), fn ($q) => $q->where('user_id', $request->user()->id))
            ->orderBy('employee_code')->get();
        $ownStaff = $staffList->firstWhere('user_id', $request->user()->id);

        return view('staff.leave.create', [
            'staffList' => $staffList,
            'ownStaff' => $ownStaff,
        ]);
    }

    public function store(Request $request, LeaveService $leaveService): RedirectResponse
    {
        $data = $request->validate([
            'staff_id' => ['required', 'exists:staff,id'],
            'leave_type' => ['required', 'in:casual,sick,earned,unpaid,other'],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['required', 'date', 'after_or_equal:starts_on'],
            'reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $staff = Staff::query()->findOrFail($data['staff_id']);
        abort_unless($this->mayFileForOthers($request) || (int) $staff->user_id === (int) $request->user()->id, 403, 'You can only apply for your own leave.');

        try {
            $leaveService->apply($staff, $data['leave_type'], $data['starts_on'], $data['ends_on'], $data['reason'] ?? null, $request->user());
        } catch (RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('staff.leave.index')->with('success', 'Leave request submitted.');
    }

    /** Office, principal and management may record leave on someone's behalf. */
    private function mayFileForOthers(Request $request): bool
    {
        return $request->user()->hasAnyPermission('staff.manage', 'staff.leave.approve');
    }

    public function approve(LeaveRequest $leave, LeaveService $leaveService, Request $request): RedirectResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;

        try {
            $leaveService->approveByLeave($leave, $request->user(), $note);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Leave approved.');
    }

    public function reject(LeaveRequest $leave, LeaveService $leaveService, Request $request): RedirectResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;

        try {
            $leaveService->rejectByLeave($leave, $request->user(), $note);
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Leave rejected.');
    }
}
