<?php

namespace App\Services;

use App\Models\ApprovalRequest;
use App\Models\User;
use App\Services\Accounts\RefundService;

/**
 * Thin refund flow for Phase 3 exit criteria (approve ≠ execute, no double execute, preserve payment history).
 */
class FeeRefundService
{
    public function __construct(private RefundService $refunds) {}

    /**
     * @param  array{fee_payment_id:int, amount:float|int|string, reason:string, type?:string, requires_dual_approval?:bool}  $data
     */
    public function request(array $data, User $actor): ApprovalRequest
    {
        return $this->refunds->request($data, $actor);
    }

    public function approve(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        return $this->refunds->approve($approval, $actor, $note);
    }

    public function execute(ApprovalRequest $approval, User $actor, string $reference, ?string $note = null): ApprovalRequest
    {
        return $this->refunds->execute($approval, $actor, $reference, $note);
    }

    public function reject(ApprovalRequest $approval, User $actor, ?string $note = null): ApprovalRequest
    {
        return $this->refunds->reject($approval, $actor, $note);
    }
}
