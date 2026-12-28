<?php

namespace App\Services\Accounts;

use App\Models\ApprovalRequest;
use App\Models\Expense;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\AuditLogger;
use App\Services\SettingsService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ExpenseService
{
    public function __construct(
        private ApprovalEngine $approvals,
        private AuditLogger $auditLogger,
        private SettingsService $settings,
    ) {}

    /**
     * @param  array{title:string, amount:float|int|string, expense_date:string, category?:string, vendor_id?:int|null, purchase_request_id?:int|null, notes?:string|null, requires_dual_approval?:bool}  $data
     */
    public function create(array $data, User $actor): Expense
    {
        $amount = round((float) $data['amount'], 2);
        if ($amount <= 0) {
            throw new RuntimeException('Amount must be greater than zero.');
        }

        $purchaseId = $data['purchase_request_id'] ?? null;
        if ($purchaseId) {
            $purchase = PurchaseRequest::query()->findOrFail($purchaseId);
            if ($purchase->status !== PurchaseRequest::STATUS_EXECUTED) {
                throw new RuntimeException('Expense can only be linked to executed purchases.');
            }
            if (! $purchase->received_at) {
                throw new RuntimeException('Record the goods as received before paying for them.');
            }

            $billed = (float) Expense::query()->where('purchase_request_id', $purchase->id)->where('status', '!=', Expense::STATUS_REJECTED)->sum('amount');
            if ($billed + $amount > (float) $purchase->estimated_amount + 0.009) {
                throw new RuntimeException('This would pay more than the approved purchase amount.');
            }
        }

        $threshold = (float) $this->settings->get('finance', 'dual_approval_threshold', 10000);
        $requiresDual = (bool) ($data['requires_dual_approval'] ?? false) || $amount >= $threshold;

        return DB::transaction(function () use ($data, $actor, $amount, $purchaseId, $requiresDual): Expense {
            $expense = Expense::query()->create([
                'purchase_request_id' => $purchaseId,
                'vendor_id' => $data['vendor_id'] ?? null,
                'category' => $data['category'] ?? 'general',
                'title' => $data['title'],
                'amount' => $amount,
                'expense_date' => $data['expense_date'],
                'status' => Expense::STATUS_PENDING_APPROVAL,
                'notes' => $data['notes'] ?? null,
                'recorded_by' => $actor->id,
            ]);

            $approval = $this->approvals->create(
                ApprovalRequest::TYPE_EXPENSE,
                'Expense: '.$data['title'],
                $actor,
                $expense,
                $amount,
                $requiresDual,
                ['expense_id' => $expense->id],
                ApprovalRequest::STATUS_PENDING_APPROVAL,
            );

            $expense->approval_request_id = $approval->id;
            $expense->save();

            $this->auditLogger->log('accounts', 'expense.create', $expense, null, ['amount' => $amount], null, $approval->reference());

            return $expense->fresh(['approvalRequest', 'vendor']);
        });
    }

    public function approve(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertType($approval);
        $expense = $this->resolve($approval);

        if ((int) $approval->created_by === (int) $actor->id) {
            throw new RuntimeException('You cannot act as approver on your own request.');
        }

        if (! $actor->isManagement()) {
            throw new RuntimeException('Only management can approve expenses.');
        }

        return DB::transaction(function () use ($approval, $actor, $note, $expense): ApprovalRequest {
            $result = $this->approvals->approve($approval, $actor, $note, false);

            if ($result->status === ApprovalRequest::STATUS_APPROVED) {
                $expense->status = Expense::STATUS_APPROVED;
                $expense->save();
            }

            return $result;
        });
    }

    public function pay(Expense $expense, User $actor, string $paymentReference, ?string $note = null): Expense
    {
        if ($expense->status !== Expense::STATUS_APPROVED) {
            throw new RuntimeException('Expense must be approved before payment.');
        }

        $approval = $expense->approvalRequest;
        if ($approval?->requires_dual_approval && ! $approval->dualApprovalSatisfied()) {
            throw new RuntimeException('Dual approval is required before payment.');
        }

        if (! $actor->hasPermission('accounts.expense.manage') && ! $actor->isManagement()) {
            throw new RuntimeException('Not allowed to pay expenses.');
        }

        return DB::transaction(function () use ($expense, $actor, $paymentReference, $note, $approval): Expense {
            $expense->status = Expense::STATUS_PAID;
            $expense->payment_reference = $paymentReference;
            $expense->paid_by = $actor->id;
            $expense->paid_at = now();
            $expense->save();

            if ($approval && ! $approval->isExecuted()) {
                $this->approvals->execute($approval, $actor, $paymentReference);
            }

            $this->auditLogger->log('accounts', 'expense.pay', $expense, null, [
                'payment_reference' => $paymentReference,
            ], $note);

            return $expense->fresh();
        });
    }

    public function reject(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertType($approval);
        $result = $this->approvals->reject($approval, $actor, $note);
        $expense = $this->resolve($approval);
        $expense->status = Expense::STATUS_REJECTED;
        $expense->save();

        return $result;
    }

    private function resolve(ApprovalRequest $approval): Expense
    {
        $id = (int) ($approval->payload['expense_id'] ?? $approval->subject_id ?? 0);

        return Expense::query()->findOrFail($id);
    }

    private function assertType(ApprovalRequest $approval): void
    {
        if ($approval->type !== ApprovalRequest::TYPE_EXPENSE) {
            throw new RuntimeException('Not an expense request.');
        }
    }
}
