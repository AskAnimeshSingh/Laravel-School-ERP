<?php

namespace App\Services\Accounts;

use App\Models\ApprovalRequest;
use App\Models\PurchaseQuotation;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Services\ApprovalEngine;
use App\Services\AuditLogger;
use App\Services\NumberSequence;
use App\Services\PublicUploadService;
use App\Services\SettingsService;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PurchaseRequestService
{
    public function __construct(
        private ApprovalEngine $approvals,
        private AuditLogger $auditLogger,
        private PublicUploadService $uploads,
        private SettingsService $settings,
    ) {}

    /**
     * @param  array{title:string, description?:string|null, estimated_amount?:float|int|string, is_emergency?:bool, vendor_id?:int|null}  $data
     */
    public function createDraft(array $data, User $actor): PurchaseRequest
    {
        $amount = round((float) ($data['estimated_amount'] ?? 0), 2);

        $purchase = PurchaseRequest::query()->create([
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'estimated_amount' => $amount,
            'status' => PurchaseRequest::STATUS_DRAFT,
            'is_emergency' => (bool) ($data['is_emergency'] ?? false),
            'requested_by' => $actor->id,
            'vendor_id' => $data['vendor_id'] ?? null,
        ]);

        $this->auditLogger->log('accounts', 'purchase.draft', $purchase, null, [], null);

        return $purchase;
    }

    /**
     * @param  array{vendor_id?:int|null, vendor_name?:string|null, amount:float|int|string}  $data
     */
    public function addQuotation(PurchaseRequest $purchase, array $data, ?UploadedFile $quoteFile = null): PurchaseQuotation
    {
        if ($purchase->status !== PurchaseRequest::STATUS_DRAFT) {
            throw new RuntimeException('Quotations can only be added to draft requests.');
        }

        $quotePath = $quoteFile ? $this->uploads->store($quoteFile, 'purchase-quotes') : null;

        return PurchaseQuotation::query()->create([
            'purchase_request_id' => $purchase->id,
            'vendor_id' => $data['vendor_id'] ?? null,
            'vendor_name' => $data['vendor_name'] ?? null,
            'amount' => round((float) $data['amount'], 2),
            'quote_path' => $quotePath,
        ]);
    }

    public function submit(PurchaseRequest $purchase, User $actor): PurchaseRequest
    {
        if ($purchase->status !== PurchaseRequest::STATUS_DRAFT) {
            throw new RuntimeException('Only draft requests can be submitted.');
        }

        if ((int) $purchase->requested_by !== (int) $actor->id && ! $actor->isManagement()) {
            throw new RuntimeException('Only the requester can submit this purchase.');
        }

        // The larger of the estimate and any quote decides how many signatures are needed.
        $amount = max((float) $purchase->estimated_amount, (float) $purchase->quotations()->max('amount'));

        $threshold = (float) $this->settings->get('finance', 'dual_approval_threshold', 10000);
        $requiresDual = $purchase->is_emergency || $amount >= $threshold;

        return DB::transaction(function () use ($purchase, $actor, $amount, $requiresDual): PurchaseRequest {
            $approval = $this->approvals->create(
                ApprovalRequest::TYPE_PURCHASE,
                'Purchase: '.$purchase->title,
                $actor,
                $purchase,
                $amount > 0 ? $amount : null,
                $requiresDual,
                ['purchase_request_id' => $purchase->id],
                ApprovalRequest::STATUS_PENDING_RECOMMEND,
            );

            $purchase->approval_request_id = $approval->id;
            $purchase->status = PurchaseRequest::STATUS_SUBMITTED;
            $purchase->estimated_amount = $amount > 0 ? $amount : $purchase->estimated_amount;
            $purchase->save();

            $this->auditLogger->log('accounts', 'purchase.submit', $purchase, null, [], null, $approval->reference());

            return $purchase->fresh(['approvalRequest', 'quotations']);
        });
    }

    public function recommend(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertType($approval);
        $purchase = $this->resolve($approval);

        if ((int) $approval->created_by === (int) $actor->id) {
            throw new RuntimeException('You cannot act as approver on your own request.');
        }

        if (! $actor->isManagement() && ! $actor->hasRole('principal') && ! $actor->hasPermission('accounts.purchase.approve')) {
            throw new RuntimeException('Not allowed to recommend purchases.');
        }

        $result = $this->approvals->recommend($approval, $actor, ApprovalRequest::STATUS_PENDING_APPROVAL, $note);
        $purchase->status = PurchaseRequest::STATUS_PENDING_APPROVAL;
        $purchase->save();

        return $result;
    }

    public function approve(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertType($approval);
        $purchase = $this->resolve($approval);

        if ((int) $approval->created_by === (int) $actor->id) {
            throw new RuntimeException('You cannot act as approver on your own request.');
        }

        if (! $actor->isManagement()) {
            throw new RuntimeException('Only management can approve purchases.');
        }

        return DB::transaction(function () use ($approval, $actor, $note, $purchase): ApprovalRequest {
            $result = $this->approvals->approve($approval, $actor, $note, false);

            if ($result->status === ApprovalRequest::STATUS_APPROVED) {
                $purchase->status = PurchaseRequest::STATUS_APPROVED;
                $purchase->save();
            }

            return $result;
        });
    }

    public function execute(PurchaseRequest $purchase, User $actor, ?int $selectedQuotationId = null): PurchaseRequest
    {
        $approval = $purchase->approvalRequest;
        if (! $approval || ! $approval->isApproved()) {
            throw new RuntimeException('Purchase must be approved before execution.');
        }

        if ($approval->requires_dual_approval && ! $approval->dualApprovalSatisfied()) {
            throw new RuntimeException('Dual approval is required before execution.');
        }

        if ($purchase->status !== PurchaseRequest::STATUS_APPROVED) {
            throw new RuntimeException('Invalid purchase status for execution.');
        }

        if (! $actor->hasPermission('accounts.expense.manage') && ! $actor->isManagement()) {
            throw new RuntimeException('Not allowed to execute purchases.');
        }

        return DB::transaction(function () use ($purchase, $actor, $selectedQuotationId, $approval): PurchaseRequest {
            if ($selectedQuotationId) {
                $purchase->quotations()->update(['is_selected' => false]);
                $purchase->quotations()->whereKey($selectedQuotationId)->update(['is_selected' => true]);
            }

            $poNumber = $this->nextPoNumber();
            $purchase->po_number = $poNumber;
            $purchase->status = PurchaseRequest::STATUS_EXECUTED;
            $purchase->save();

            $this->approvals->execute($approval, $actor, 'PO '.$poNumber);

            $this->auditLogger->log('accounts', 'purchase.execute', $purchase, null, ['po_number' => $poNumber]);

            return $purchase->fresh(['quotations', 'vendor']);
        });
    }

    public function receive(PurchaseRequest $purchase, User $actor, string $notes): PurchaseRequest
    {
        if ($purchase->status !== PurchaseRequest::STATUS_EXECUTED) {
            throw new RuntimeException('Issue the purchase order before recording goods.');
        }

        if ($purchase->received_at) {
            throw new RuntimeException('Goods are already recorded as received.');
        }

        $purchase->forceFill(['received_at' => now(), 'received_by' => $actor->id, 'receipt_notes' => $notes])->save();
        $this->auditLogger->log('accounts', 'purchase.received', $purchase, null, ['notes' => $notes]);

        return $purchase;
    }

    public function reject(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertType($approval);
        $result = $this->approvals->reject($approval, $actor, $note);
        $purchase = $this->resolve($approval);
        $purchase->status = PurchaseRequest::STATUS_REJECTED;
        $purchase->save();

        return $result;
    }

    private function nextPoNumber(): string
    {
        $short = $this->settings->get('identity', 'short_name', 'MAPMV') ?: 'MAPMV';
        $year = now('Asia/Kolkata')->format('Y');
        $count = NumberSequence::next('purchase', PurchaseRequest::query()->whereNotNull('po_number')->count());

        return sprintf('PO/%s-%s/%05d', $short, $year, $count);
    }

    private function resolve(ApprovalRequest $approval): PurchaseRequest
    {
        $id = (int) ($approval->payload['purchase_request_id'] ?? $approval->subject_id ?? 0);

        return PurchaseRequest::query()->findOrFail($id);
    }

    private function assertType(ApprovalRequest $approval): void
    {
        if ($approval->type !== ApprovalRequest::TYPE_PURCHASE) {
            throw new RuntimeException('Not a purchase request.');
        }
    }
}
