<?php

namespace App\Services\Staff;

use App\Models\ApprovalRequest;
use App\Models\SalaryRevision;
use App\Models\SalaryStructure;
use App\Models\Staff;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\AuditLogger;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class SalaryService
{
    public function __construct(
        private ApprovalEngine $approvals,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{basic: float|int|string, hra?: float|int|string, allowances?: float|int|string, deductions?: float|int|string, effective_from?: string|null}  $amounts
     */
    public function setStructure(Staff $staff, array $amounts, User $actor): SalaryStructure
    {
        if ($staff->status !== Staff::STATUS_APPOINTED) {
            throw new RuntimeException('Salary structure can only be set for appointed staff.');
        }

        // Anyone else raises a revision that management approves.
        if (! $actor->isManagement()) {
            throw new RuntimeException('Only management can set a salary directly. Send a revision for approval.');
        }

        $computed = $this->computeAmounts($amounts);

        return DB::transaction(function () use ($staff, $computed, $amounts, $actor): SalaryStructure {
            SalaryStructure::query()
                ->where('staff_id', $staff->id)
                ->where('status', SalaryStructure::STATUS_ACTIVE)
                ->update(['status' => SalaryStructure::STATUS_ARCHIVED]);

            $structure = SalaryStructure::query()->create([
                'staff_id' => $staff->id,
                'basic' => $computed['basic'],
                'hra' => $computed['hra'],
                'allowances' => $computed['allowances'],
                'deductions' => $computed['deductions'],
                'gross' => $computed['gross'],
                'net' => $computed['net'],
                'status' => SalaryStructure::STATUS_ACTIVE,
                'effective_from' => $amounts['effective_from'] ?? now('Asia/Kolkata')->toDateString(),
                'created_by' => $actor->id,
            ]);

            $this->auditLogger->log('staff', 'salary.structure', $structure, null, $computed, null, $staff->employee_code);

            return $structure;
        });
    }

    /**
     * @param  array{basic: float|int|string, hra?: float|int|string, allowances?: float|int|string, deductions?: float|int|string, effective_from: string, reason?: string|null}  $amounts
     */
    public function requestRevision(Staff $staff, array $amounts, User $actor): SalaryRevision
    {
        if ($staff->status !== Staff::STATUS_APPOINTED) {
            throw new RuntimeException('Salary revision requires appointed staff.');
        }

        if (! $actor->hasPermission('salary.manage') && ! $actor->isManagement()) {
            throw new RuntimeException('You cannot request salary revisions.');
        }

        $active = $staff->activeSalaryStructure;
        $computed = $this->computeAmounts($amounts);

        return DB::transaction(function () use ($staff, $amounts, $actor, $active, $computed): SalaryRevision {
            $revision = SalaryRevision::query()->create([
                'staff_id' => $staff->id,
                'salary_structure_id' => $active?->id,
                'basic' => $computed['basic'],
                'hra' => $computed['hra'],
                'allowances' => $computed['allowances'],
                'deductions' => $computed['deductions'],
                'gross' => $computed['gross'],
                'net' => $computed['net'],
                'effective_from' => $amounts['effective_from'],
                'status' => SalaryRevision::STATUS_PENDING,
                'reason' => $amounts['reason'] ?? null,
                'requested_by' => $actor->id,
            ]);

            $approval = $this->approvals->create(
                ApprovalRequest::TYPE_SALARY_REVISION,
                'Salary revision: '.$staff->fullName(),
                $actor,
                $revision,
                (float) $computed['net'],
                false,
                ['salary_revision_id' => $revision->id, 'staff_id' => $staff->id],
                ApprovalRequest::STATUS_PENDING_APPROVAL,
            );

            $revision->approval_request_id = $approval->id;
            $revision->save();

            return $revision->fresh(['approvalRequest']);
        });
    }

    public function approveRevision(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        if ($approval->type !== ApprovalRequest::TYPE_SALARY_REVISION) {
            throw new RuntimeException('Invalid approval type.');
        }

        if (! $actor->isManagement() && ! $actor->hasPermission('salary.revise.approve')) {
            throw new RuntimeException('Only management can approve salary revisions.');
        }

        $revision = $this->resolveRevision($approval);
        $staff = $revision->staff ?? Staff::query()->findOrFail($revision->staff_id);

        return DB::transaction(function () use ($approval, $actor, $note, $revision, $staff): ApprovalRequest {
            $result = $this->approvals->approve($approval, $actor, $note);

            $scheduled = $revision->effective_from->toDateString() > now('Asia/Kolkata')->toDateString();

            if (! $scheduled) {
                SalaryStructure::query()
                    ->where('staff_id', $staff->id)
                    ->where('status', SalaryStructure::STATUS_ACTIVE)
                    ->update(['status' => SalaryStructure::STATUS_ARCHIVED]);
            }

            SalaryStructure::query()->create([
                'staff_id' => $staff->id,
                'basic' => $revision->basic,
                'hra' => $revision->hra,
                'allowances' => $revision->allowances,
                'deductions' => $revision->deductions,
                'gross' => $revision->gross,
                'net' => $revision->net,
                'status' => $scheduled ? SalaryStructure::STATUS_SCHEDULED : SalaryStructure::STATUS_ACTIVE,
                'effective_from' => $revision->effective_from,
                'created_by' => $actor->id,
            ]);

            $revision->status = SalaryRevision::STATUS_APPROVED;
            $revision->save();

            return $result;
        });
    }

    public function rejectRevision(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        if ($approval->type !== ApprovalRequest::TYPE_SALARY_REVISION) {
            throw new RuntimeException('Invalid approval type.');
        }

        $revision = $this->resolveRevision($approval);

        return DB::transaction(function () use ($approval, $actor, $note, $revision): ApprovalRequest {
            $result = $this->approvals->reject($approval, $actor, $note);

            $revision->status = SalaryRevision::STATUS_REJECTED;
            $revision->save();

            return $result;
        });
    }

    /**
     * @param  array{basic: float|int|string, hra?: float|int|string, allowances?: float|int|string, deductions?: float|int|string}  $amounts
     * @return array{basic: float, hra: float, allowances: float, deductions: float, gross: float, net: float}
     */
    private function computeAmounts(array $amounts): array
    {
        $basic = round((float) $amounts['basic'], 2);
        $hra = round((float) ($amounts['hra'] ?? 0), 2);
        $allowances = round((float) ($amounts['allowances'] ?? 0), 2);
        $deductions = round((float) ($amounts['deductions'] ?? 0), 2);
        $gross = round($basic + $hra + $allowances, 2);
        $net = round($gross - $deductions, 2);

        return compact('basic', 'hra', 'allowances', 'deductions', 'gross', 'net');
    }

    private function resolveRevision(ApprovalRequest $approval): SalaryRevision
    {
        if ($approval->subject instanceof SalaryRevision) {
            return $approval->subject->loadMissing('staff');
        }

        $id = (int) ($approval->payload['salary_revision_id'] ?? $approval->subject_id);

        return SalaryRevision::query()->with('staff')->findOrFail($id);
    }
}
