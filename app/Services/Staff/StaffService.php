<?php

namespace App\Services\Staff;

use App\Models\ApprovalRequest;
use App\Models\LeaveBalance;
use App\Models\SalaryStructure;
use App\Models\Staff;
use App\Models\StaffDocument;
use App\Models\User;
use App\Services\AccountService;
use App\Services\ApprovalEngine;
use App\Services\AuditLogger;
use App\Services\PublicUploadService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StaffService
{
    public function __construct(
        private ApprovalEngine $approvals,
        private AuditLogger $auditLogger,
        private PublicUploadService $uploads,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function createDraft(array $data, User $actor): Staff
    {
        if (! $actor->hasPermission('staff.manage') && ! $actor->isManagement()) {
            throw new RuntimeException('You cannot create staff records.');
        }

        $staff = Staff::query()->create([
            'employee_code' => $this->nextEmployeeCode(),
            'first_name' => $data['first_name'],
            'middle_name' => $data['middle_name'] ?? null,
            'last_name' => $data['last_name'] ?? null,
            'gender' => $data['gender'] ?? null,
            'date_of_birth' => $data['date_of_birth'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'designation' => $data['designation'] ?? null,
            'department' => $data['department'] ?? null,
            'joining_date' => $data['joining_date'] ?? null,
            'employment_type' => $data['employment_type'] ?? 'permanent',
            'status' => Staff::STATUS_DRAFT,
            'address' => $data['address'] ?? null,
            'qualifications' => $data['qualifications'] ?? null,
            'notes' => $data['notes'] ?? null,
            'created_by' => $actor->id,
        ]);

        $this->auditLogger->log('staff', 'create_draft', $staff, null, [], null, $staff->employee_code);

        return $staff;
    }

    public function submitForVerify(Staff $staff, User $actor): Staff
    {
        if ($staff->status !== Staff::STATUS_DRAFT) {
            throw new RuntimeException('Only draft staff can be submitted for verification.');
        }

        return DB::transaction(function () use ($staff, $actor): Staff {
            $approval = $this->approvals->create(
                ApprovalRequest::TYPE_STAFF_APPOINTMENT,
                'Staff appointment: '.$staff->fullName().' ('.$staff->employee_code.')',
                $actor,
                $staff,
                null,
                false,
                ['staff_id' => $staff->id],
                ApprovalRequest::STATUS_DRAFT,
            );

            $this->approvals->submit($approval, $actor, ApprovalRequest::STATUS_PENDING_VERIFY);

            $staff->status = Staff::STATUS_PENDING_VERIFY;
            $staff->approval_request_id = $approval->id;
            $staff->save();

            return $staff->fresh(['approvalRequest']);
        });
    }

    public function verify(Staff $staff, User $actor, ?string $note = null): Staff
    {
        if ($staff->status !== Staff::STATUS_PENDING_VERIFY) {
            throw new RuntimeException('Staff is not awaiting verification.');
        }

        if (! $actor->hasPermission('staff.appoint.verify') && ! $actor->isManagement()) {
            throw new RuntimeException('Only principal can verify staff appointments.');
        }

        if (! $actor->hasRole('principal') && ! $actor->isManagement()) {
            throw new RuntimeException('Only principal can verify staff appointments.');
        }

        $approval = $this->resolveAppointmentApproval($staff);

        return DB::transaction(function () use ($staff, $actor, $note, $approval): Staff {
            $this->approvals->verify($approval, $actor, ApprovalRequest::STATUS_PENDING_APPROVAL, $note);

            $staff->status = Staff::STATUS_PENDING_APPROVAL;
            $staff->save();

            return $staff->fresh(['approvalRequest']);
        });
    }

    public function recommend(Staff $staff, User $actor, ?string $note = null): Staff
    {
        $approval = $this->resolveAppointmentApproval($staff);

        if ($approval->status !== ApprovalRequest::STATUS_PENDING_RECOMMEND) {
            throw new RuntimeException('This appointment is not awaiting recommendation.');
        }

        if (! $actor->hasRole('principal') && ! $actor->isManagement()) {
            throw new RuntimeException('Only principal can recommend staff appointments.');
        }

        return DB::transaction(function () use ($staff, $actor, $note, $approval): Staff {
            $this->approvals->recommend($approval, $actor, ApprovalRequest::STATUS_PENDING_APPROVAL, $note);

            $staff->status = Staff::STATUS_PENDING_APPROVAL;
            $staff->save();

            return $staff->fresh(['approvalRequest']);
        });
    }

    public function approveAppointment(Staff $staff, User $actor, ?string $note = null, ?array $salaryStub = null): Staff
    {
        if ($staff->status !== Staff::STATUS_PENDING_APPROVAL) {
            throw new RuntimeException('Staff is not awaiting final appointment approval.');
        }

        if (! $actor->isManagement()) {
            throw new RuntimeException('Only management can finally approve staff appointments.');
        }

        $approval = $this->resolveAppointmentApproval($staff);

        return DB::transaction(function () use ($staff, $actor, $note, $approval, $salaryStub): Staff {
            $this->approvals->approve($approval, $actor, $note);

            $staff->status = Staff::STATUS_APPOINTED;
            $staff->appointed_at = now();
            $staff->save();

            $year = (int) now('Asia/Kolkata')->format('Y');

            foreach ([LeaveBalance::TYPE_CASUAL => 12, LeaveBalance::TYPE_SICK => 6] as $type => $allocated) {
                LeaveBalance::query()->firstOrCreate(
                    ['staff_id' => $staff->id, 'year' => $year, 'leave_type' => $type],
                    ['allocated' => $allocated, 'used' => 0],
                );
            }

            if ($salaryStub) {
                $this->createSalaryStub($staff, $salaryStub, $actor);
            }

            $this->auditLogger->log('staff', 'appoint', $staff, null, [], null, $staff->employee_code);

            return $staff->fresh(['leaveBalances', 'activeSalaryStructure']);
        });
    }

    public function approveAppointmentViaApproval(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        if ($approval->type !== ApprovalRequest::TYPE_STAFF_APPOINTMENT) {
            throw new RuntimeException('Invalid approval type.');
        }

        $staff = $approval->subject instanceof Staff
            ? $approval->subject
            : Staff::query()->findOrFail($approval->subject_id);

        $this->approveAppointment($staff, $actor, $note);

        return $approval->fresh(['actions']);
    }

    public function rejectAppointment(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        if ($approval->type !== ApprovalRequest::TYPE_STAFF_APPOINTMENT) {
            throw new RuntimeException('Invalid approval type.');
        }

        return DB::transaction(function () use ($approval, $actor, $note): ApprovalRequest {
            $result = $this->approvals->reject($approval, $actor, $note);

            $staff = $approval->subject instanceof Staff
                ? $approval->subject
                : Staff::query()->find($approval->subject_id);

            if ($staff) {
                $staff->status = Staff::STATUS_DRAFT;
                $staff->save();
            }

            return $result;
        });
    }

    public function verifyViaApproval(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $staff = $this->staffFromApproval($approval);
        $this->verify($staff, $actor, $note);

        return $approval->fresh(['actions']);
    }

    public function recommendViaApproval(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $staff = $this->staffFromApproval($approval);
        $this->recommend($staff, $actor, $note);

        return $approval->fresh(['actions']);
    }

    public function archive(Staff $staff, User $actor): Staff
    {
        if (! $actor->hasPermission('staff.manage') && ! $actor->isManagement()) {
            throw new RuntimeException('You cannot archive staff.');
        }

        $staff->status = Staff::STATUS_ARCHIVED;
        $staff->archived_at = now();
        $staff->save();

        if ($staff->user) {
            $staff->user->forceFill(['is_active' => false])->save();
            app(AccountService::class)->endSessions($staff->user);
        }

        $this->auditLogger->log('staff', 'archive', $staff, null, [], null, $staff->employee_code);

        return $staff;
    }

    public function uploadDocument(Staff $staff, UploadedFile $file, string $docType, User $actor, ?string $title = null): StaffDocument
    {
        $path = $this->uploads->store($file, 'staff/'.$staff->id);

        return StaffDocument::query()->create([
            'staff_id' => $staff->id,
            'doc_type' => $docType,
            'title' => $title,
            'path' => $path,
            'uploaded_by' => $actor->id,
        ]);
    }

    private function nextEmployeeCode(): string
    {
        $year = now('Asia/Kolkata')->format('Y');
        $prefix = "EMP/{$year}/";

        $last = Staff::query()
            ->where('employee_code', 'like', $prefix.'%')
            ->orderByDesc('id')
            ->value('employee_code');

        $sequence = 1;
        if ($last && preg_match('/(\d+)$/', $last, $matches)) {
            $sequence = (int) $matches[1] + 1;
        }

        return $prefix.str_pad((string) $sequence, 5, '0', STR_PAD_LEFT);
    }

    private function resolveAppointmentApproval(Staff $staff): ApprovalRequest
    {
        if (! $staff->approval_request_id) {
            throw new RuntimeException('No approval linked to this staff record.');
        }

        return ApprovalRequest::query()->findOrFail($staff->approval_request_id);
    }

    private function staffFromApproval(ApprovalRequest $approval): Staff
    {
        if ($approval->type !== ApprovalRequest::TYPE_STAFF_APPOINTMENT) {
            throw new RuntimeException('Invalid approval type.');
        }

        if ($approval->subject instanceof Staff) {
            return $approval->subject;
        }

        return Staff::query()->findOrFail($approval->subject_id);
    }

    /**
     * @param  array{basic?: float|int|string, hra?: float|int|string, allowances?: float|int|string, deductions?: float|int|string}  $amounts
     */
    private function createSalaryStub(Staff $staff, array $amounts, User $actor): SalaryStructure
    {
        $basic = round((float) ($amounts['basic'] ?? 0), 2);
        $hra = round((float) ($amounts['hra'] ?? 0), 2);
        $allowances = round((float) ($amounts['allowances'] ?? 0), 2);
        $deductions = round((float) ($amounts['deductions'] ?? 0), 2);
        $gross = round($basic + $hra + $allowances, 2);
        $net = round($gross - $deductions, 2);

        return SalaryStructure::query()->create([
            'staff_id' => $staff->id,
            'basic' => $basic,
            'hra' => $hra,
            'allowances' => $allowances,
            'deductions' => $deductions,
            'gross' => $gross,
            'net' => $net,
            'status' => SalaryStructure::STATUS_ACTIVE,
            'effective_from' => now('Asia/Kolkata')->toDateString(),
            'created_by' => $actor->id,
        ]);
    }
}
