<?php

namespace App\Services\Staff;

use App\Models\ApprovalRequest;
use App\Models\LeaveBalance;
use App\Models\LeaveRequest;
use App\Models\Staff;
use App\Models\StaffAttendance;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\AuditLogger;
use App\Services\Notifier;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LeaveService
{
    public function __construct(
        private ApprovalEngine $approvals,
        private AuditLogger $auditLogger,
    ) {}

    public function apply(Staff $staff, string $type, string $startsOn, string $endsOn, ?string $reason, User $actor): LeaveRequest
    {
        $canApply = $actor->isManagement()
            || $actor->hasPermission('staff.leave.request')
            || (int) $staff->user_id === (int) $actor->id;

        if (! $canApply) {
            throw new RuntimeException('You cannot request leave for this staff member.');
        }

        $start = Carbon::parse($startsOn);
        $end = Carbon::parse($endsOn);
        if ($end->lt($start)) {
            throw new RuntimeException('End date cannot be before start date.');
        }

        $days = (int) $start->diffInDays($end) + 1;

        $overlaps = LeaveRequest::query()
            ->where('staff_id', $staff->id)
            ->whereIn('status', [LeaveRequest::STATUS_PENDING, LeaveRequest::STATUS_APPROVED])
            ->whereDate('starts_on', '<=', $end->toDateString())
            ->whereDate('ends_on', '>=', $start->toDateString())
            ->exists();
        if ($overlaps) {
            throw new RuntimeException('Leave has already been requested for some of these dates.');
        }

        return DB::transaction(function () use ($staff, $type, $startsOn, $endsOn, $reason, $actor, $days): LeaveRequest {
            $leave = LeaveRequest::query()->create([
                'staff_id' => $staff->id,
                'user_id' => $actor->id,
                'leave_type' => $type,
                'starts_on' => $startsOn,
                'ends_on' => $endsOn,
                'days' => $days,
                'status' => LeaveRequest::STATUS_PENDING,
                'reason' => $reason,
            ]);

            $approvalStatus = ApprovalRequest::STATUS_PENDING_APPROVAL;

            $approval = $this->approvals->create(
                ApprovalRequest::TYPE_LEAVE,
                'Leave: '.$staff->fullName().' ('.$days.' days '.$type.')',
                $actor,
                $leave,
                null,
                false,
                [
                    'leave_request_id' => $leave->id,
                    'staff_id' => $staff->id,
                    'requires_management' => $staff->isPrincipalRole(),
                ],
                $approvalStatus,
            );

            $leave->approval_request_id = $approval->id;
            $leave->save();

            $this->auditLogger->log('staff', 'leave.apply', $leave, null, ['days' => $days], null, $staff->employee_code);

            return $leave->fresh(['approvalRequest', 'staff']);
        });
    }

    public function approve(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertLeaveApproval($approval);
        $leave = $this->resolveLeave($approval);
        $staff = $leave->staff ?? Staff::query()->findOrFail($leave->staff_id);

        $requiresManagement = (bool) ($approval->payload['requires_management'] ?? $staff->isPrincipalRole());

        if ($requiresManagement) {
            if (! $actor->isManagement()) {
                throw new RuntimeException('Principal leave requires management approval.');
            }
        } else {
            if (! $actor->hasPermission('staff.leave.approve') && ! $actor->isManagement()) {
                throw new RuntimeException('Only principal can approve this leave.');
            }
            if (! $actor->hasRole('principal') && ! $actor->isManagement()) {
                throw new RuntimeException('Only principal can approve this leave.');
            }
        }

        $this->assertNotSelfLeave($leave, $staff, $actor);

        return DB::transaction(function () use ($approval, $actor, $note, $leave, $staff): ApprovalRequest {
            $result = $this->approvals->approve($approval, $actor, $note);

            $leave->status = LeaveRequest::STATUS_APPROVED;
            $leave->approved_by = $actor->id;
            $leave->decided_at = now();
            $leave->save();

            $this->incrementLeaveBalance($staff, $leave);
            $this->markAttendancesAsLeave($staff, $leave);
            app(Notifier::class)->users($staff->user, 'Leave approved', $leave->starts_on->format('d-m-Y').' to '.$leave->ends_on->format('d-m-Y'), 'leave.decided');

            return $result;
        });
    }

    public function reject(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertLeaveApproval($approval);
        $leave = $this->resolveLeave($approval);

        return DB::transaction(function () use ($approval, $actor, $note, $leave): ApprovalRequest {
            $result = $this->approvals->reject($approval, $actor, $note);

            $leave->status = LeaveRequest::STATUS_REJECTED;
            $leave->approved_by = $actor->id;
            $leave->decided_at = now();
            $leave->save();
            app(Notifier::class)->users($leave->staff?->user, 'Leave not approved', $note ?: 'Please speak to the principal.', 'leave.decided');

            return $result;
        });
    }

    public function approveByLeave(LeaveRequest $leave, User $actor, ?string $note = null): ApprovalRequest
    {
        if (! $leave->approval_request_id) {
            throw new RuntimeException('No approval linked to this leave request.');
        }

        $approval = ApprovalRequest::query()->findOrFail($leave->approval_request_id);

        return $this->approve($approval, $actor, $note);
    }

    public function rejectByLeave(LeaveRequest $leave, User $actor, ?string $note = null): ApprovalRequest
    {
        if (! $leave->approval_request_id) {
            throw new RuntimeException('No approval linked to this leave request.');
        }

        $approval = ApprovalRequest::query()->findOrFail($leave->approval_request_id);

        return $this->reject($approval, $actor, $note);
    }

    private function incrementLeaveBalance(Staff $staff, LeaveRequest $leave): void
    {
        $year = (int) Carbon::parse($leave->starts_on)->format('Y');

        $balance = LeaveBalance::query()->firstOrCreate(
            ['staff_id' => $staff->id, 'year' => $year, 'leave_type' => $leave->leave_type],
            ['allocated' => $leave->leave_type === LeaveBalance::TYPE_SICK ? 6 : 12, 'used' => 0],
        );

        $balance->used = round((float) $balance->used + (float) $leave->days, 2);
        $balance->save();
    }

    private function markAttendancesAsLeave(Staff $staff, LeaveRequest $leave): void
    {
        $cursor = Carbon::parse($leave->starts_on);
        $end = Carbon::parse($leave->ends_on);

        while ($cursor->lte($end)) {
            $date = $cursor->toDateString();
            $existing = StaffAttendance::query()
                ->where('staff_id', $staff->id)
                ->whereDate('attendance_date', $date)
                ->first();

            if ($existing && $existing->status !== StaffAttendance::STATUS_LEAVE) {
                $existing->update(['status' => StaffAttendance::STATUS_LEAVE, 'remarks' => 'Approved leave #'.$leave->id]);
            }

            if (! $existing) {
                StaffAttendance::query()->create([
                    'staff_id' => $staff->id,
                    'attendance_date' => $date,
                    'status' => StaffAttendance::STATUS_LEAVE,
                    'marked_by' => null,
                    'remarks' => 'Auto-marked from approved leave #'.$leave->id,
                ]);
            }

            $cursor->addDay();
        }
    }

    private function assertLeaveApproval(ApprovalRequest $approval): void
    {
        if ($approval->type !== ApprovalRequest::TYPE_LEAVE) {
            throw new RuntimeException('Invalid approval type.');
        }
    }

    private function resolveLeave(ApprovalRequest $approval): LeaveRequest
    {
        if ($approval->subject instanceof LeaveRequest) {
            return $approval->subject->loadMissing('staff');
        }

        $id = (int) ($approval->payload['leave_request_id'] ?? $approval->subject_id);

        return LeaveRequest::query()->with('staff')->findOrFail($id);
    }

    private function assertNotSelfLeave(LeaveRequest $leave, Staff $staff, User $actor): void
    {
        if ((int) $leave->user_id === (int) $actor->id) {
            throw new RuntimeException('You cannot approve your own leave request.');
        }

        if ((int) $staff->user_id === (int) $actor->id) {
            throw new RuntimeException('You cannot approve your own leave request.');
        }
    }
}
