<?php

namespace App\Services;

use App\Models\ApprovalAction;
use App\Models\ApprovalRequest;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ApprovalEngine
{
    public function __construct(private AuditLogger $auditLogger) {}

    /**
     * @param  array<string, mixed>  $payload
     */
    public function create(
        string $type,
        string $title,
        User $creator,
        ?Model $subject = null,
        ?float $amount = null,
        bool $requiresDualApproval = false,
        array $payload = [],
        string $status = ApprovalRequest::STATUS_DRAFT,
    ): ApprovalRequest {
        $request = ApprovalRequest::query()->create([
            'type' => $type,
            'subject_type' => $subject ? $subject::class : null,
            'subject_id' => $subject?->getKey(),
            'title' => $title,
            'status' => $status,
            'amount' => $amount,
            'requires_dual_approval' => $requiresDualApproval,
            'dual_approvals_count' => 0,
            'created_by' => $creator->id,
            'current_step' => $status,
            'payload' => $payload,
        ]);

        $this->recordAction($request, $creator, 'create', 'Request created');

        $this->auditLogger->log(
            'approvals',
            'create',
            $request,
            null,
            ['type' => $type, 'title' => $title, 'amount' => $amount],
            null,
            $request->reference(),
        );

        return $request;
    }

    public function submit(ApprovalRequest $request, User $actor, string $nextStatus = ApprovalRequest::STATUS_PENDING_VERIFY): ApprovalRequest
    {
        $this->assertOpen($request);
        $this->assertNotSelfBlocked($request, $actor, 'submit');

        return $this->transition($request, $actor, 'submit', $nextStatus);
    }

    public function verify(ApprovalRequest $request, User $actor, string $nextStatus = ApprovalRequest::STATUS_PENDING_RECOMMEND, ?string $note = null): ApprovalRequest
    {
        $this->assertStatus($request, [ApprovalRequest::STATUS_PENDING_VERIFY, ApprovalRequest::STATUS_SUBMITTED]);
        $this->preventSelfApproval($request, $actor);

        return $this->transition($request, $actor, 'verify', $nextStatus, $note);
    }

    public function recommend(ApprovalRequest $request, User $actor, string $nextStatus = ApprovalRequest::STATUS_PENDING_APPROVAL, ?string $note = null): ApprovalRequest
    {
        $this->assertStatus($request, [ApprovalRequest::STATUS_PENDING_RECOMMEND]);
        $this->preventSelfApproval($request, $actor);

        return $this->transition($request, $actor, 'recommend', $nextStatus, $note);
    }

    public function approve(ApprovalRequest $request, User $actor, ?string $note = null, bool $moveToExecution = false): ApprovalRequest
    {
        $this->assertStatus($request, [
            ApprovalRequest::STATUS_PENDING_APPROVAL,
            ApprovalRequest::STATUS_PENDING_SECOND_APPROVAL,
            ApprovalRequest::STATUS_PENDING,
        ]);
        $this->preventSelfApproval($request, $actor);

        if ($this->actorAlreadyApproved($request, $actor)) {
            throw new RuntimeException('You already approved this request.');
        }

        return DB::transaction(function () use ($request, $actor, $note, $moveToExecution): ApprovalRequest {
            $request->dual_approvals_count = (int) $request->dual_approvals_count + 1;
            $this->recordAction($request, $actor, 'approve', $note);

            if ($request->requires_dual_approval && $request->dual_approvals_count < 2) {
                $request->status = ApprovalRequest::STATUS_PENDING_SECOND_APPROVAL;
                $request->current_step = ApprovalRequest::STATUS_PENDING_SECOND_APPROVAL;
                $request->save();

                $this->audit($request, $actor, 'approve_partial', $note);

                return $request->fresh(['actions']);
            }

            $next = $moveToExecution
                ? ApprovalRequest::STATUS_PENDING_EXECUTION
                : ApprovalRequest::STATUS_APPROVED;

            $request->status = $next;
            $request->current_step = $next;
            $request->save();

            $this->audit($request, $actor, 'approve', $note);

            return $request->fresh(['actions']);
        });
    }

    public function reject(ApprovalRequest $request, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertOpen($request);
        $this->preventSelfApproval($request, $actor);

        if (! $this->mayReject($request, $actor)) {
            throw new RuntimeException('You are not allowed to reject this request at its current step.');
        }

        return $this->transition($request, $actor, 'reject', ApprovalRequest::STATUS_REJECTED, $note);
    }

    public function returnForCorrection(ApprovalRequest $request, User $actor, string $note): ApprovalRequest
    {
        $this->assertStatus($request, [
            ApprovalRequest::STATUS_PENDING_VERIFY,
            ApprovalRequest::STATUS_PENDING_RECOMMEND,
            ApprovalRequest::STATUS_PENDING_APPROVAL,
        ]);
        $this->preventSelfApproval($request, $actor);

        if (! $this->mayReject($request, $actor)) {
            throw new RuntimeException('You are not allowed to return this request at its current step.');
        }

        $request->payload = ($request->payload ?? []) + ['returned_from' => $request->status];

        return $this->transition($request, $actor, 'return', ApprovalRequest::STATUS_RETURNED, $note);
    }

    public function resubmit(ApprovalRequest $request, User $actor, string $note): ApprovalRequest
    {
        $this->assertStatus($request, [ApprovalRequest::STATUS_RETURNED]);

        if ((int) $request->created_by !== (int) $actor->id) {
            throw new RuntimeException('Only the person who raised the request can send it again.');
        }

        $payload = $request->payload;
        $status = $payload['returned_from'] ?? ApprovalRequest::STATUS_PENDING_APPROVAL;
        unset($payload['returned_from']);
        $request->payload = $payload;

        return $this->transition($request, $actor, 'resubmit', $status, $note);
    }

    /**
     * Management may reject anything still undecided or awaiting execution. Others only the step
     * that is theirs: principal for leave and recommendations, accounts for verification.
     */
    public function mayReject(ApprovalRequest $request, User $actor): bool
    {
        if ($actor->isManagement()) {
            return true;
        }

        return match ($request->status) {
            ApprovalRequest::STATUS_PENDING_VERIFY => $actor->hasAnyPermission('fees.waiver.verify', 'fees.refund.verify', 'staff.appoint.verify'),
            ApprovalRequest::STATUS_PENDING_RECOMMEND => $actor->hasRole('principal'),
            ApprovalRequest::STATUS_PENDING_APPROVAL => $request->type === ApprovalRequest::TYPE_LEAVE
                && ! ($request->payload['requires_management'] ?? false)
                && $actor->hasRole('principal'),
            default => false,
        };
    }

    public function markPendingExecution(ApprovalRequest $request, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertStatus($request, [ApprovalRequest::STATUS_APPROVED]);

        return $this->transition($request, $actor, 'queue_execution', ApprovalRequest::STATUS_PENDING_EXECUTION, $note);
    }

    public function execute(ApprovalRequest $request, User $actor, ?string $note = null, ?callable $callback = null): ApprovalRequest
    {
        if ($request->isExecuted()) {
            throw new RuntimeException('Request already executed.');
        }

        if ($request->requires_dual_approval && ! $request->dualApprovalSatisfied()) {
            throw new RuntimeException('Dual approval is required before execution.');
        }

        $this->assertStatus($request, [
            ApprovalRequest::STATUS_APPROVED,
            ApprovalRequest::STATUS_PENDING_EXECUTION,
        ]);

        return DB::transaction(function () use ($request, $actor, $note, $callback): ApprovalRequest {
            if ($callback) {
                $callback($request);
            }

            $request->status = ApprovalRequest::STATUS_EXECUTED;
            $request->current_step = ApprovalRequest::STATUS_EXECUTED;
            $request->executed_at = now();
            $request->executed_by = $actor->id;
            $request->save();

            $this->recordAction($request, $actor, 'execute', $note);
            $this->audit($request, $actor, 'execute', $note);

            return $request->fresh(['actions']);
        });
    }

    public function cancel(ApprovalRequest $request, User $actor, ?string $note = null): ApprovalRequest
    {
        $this->assertOpen($request);

        if ((int) $request->created_by !== (int) $actor->id && ! $actor->isManagement()) {
            throw new RuntimeException('Only the requester or management can cancel a request.');
        }

        return DB::transaction(function () use ($request, $actor, $note): ApprovalRequest {
            $subject = $request->subject;
            if ($subject && array_key_exists('status', $subject->getAttributes())) {
                $draftAgain = in_array($request->type, [ApprovalRequest::TYPE_STAFF_APPOINTMENT, ApprovalRequest::TYPE_FEE_STRUCTURE_PUBLISH], true);
                if (! in_array($request->type, [ApprovalRequest::TYPE_PAYMENT_REVERSAL, ApprovalRequest::TYPE_RESULT_CORRECTION], true)) {
                    $subject->forceFill(['status' => $draftAgain ? 'draft' : 'cancelled'])->save();
                }
            }

            return $this->transition($request, $actor, 'cancel', ApprovalRequest::STATUS_CANCELLED, $note);
        });
    }

    private function transition(ApprovalRequest $request, User $actor, string $action, string $status, ?string $note = null): ApprovalRequest
    {
        return DB::transaction(function () use ($request, $actor, $action, $status, $note): ApprovalRequest {
            $request->status = $status;
            $request->current_step = $status;
            $request->save();

            $this->recordAction($request, $actor, $action, $note);
            $this->audit($request, $actor, $action, $note);

            return $request->fresh(['actions']);
        });
    }

    private function recordAction(ApprovalRequest $request, User $actor, string $action, ?string $note = null): ApprovalAction
    {
        return ApprovalAction::query()->create([
            'approval_request_id' => $request->id,
            'action' => $action,
            'actor_id' => $actor->id,
            'decision_note' => $note,
            'created_at' => now(),
        ]);
    }

    private function audit(ApprovalRequest $request, User $actor, string $action, ?string $note): void
    {
        $this->auditLogger->log(
            'approvals',
            $action,
            $request,
            null,
            [
                'status' => $request->status,
                'actor_id' => $actor->id,
                'note' => $note,
            ],
            $note,
            $request->reference(),
        );
    }

    private function assertOpen(ApprovalRequest $request): void
    {
        if (! $request->isOpen() && ! $request->isDraft()) {
            throw new RuntimeException('This approval request is closed.');
        }
    }

    /**
     * @param  list<string>  $statuses
     */
    private function assertStatus(ApprovalRequest $request, array $statuses): void
    {
        if (! in_array($request->status, $statuses, true)) {
            throw new RuntimeException('Invalid approval step for current status ['.$request->status.'].');
        }
    }

    private function preventSelfApproval(ApprovalRequest $request, User $actor): void
    {
        if ((int) $request->created_by === (int) $actor->id) {
            throw new RuntimeException('You cannot act as approver on your own request.');
        }
    }

    private function assertNotSelfBlocked(ApprovalRequest $request, User $actor, string $action): void
    {
        // submit by creator is allowed
        if ($action === 'submit') {
            return;
        }

        $this->preventSelfApproval($request, $actor);
    }

    private function actorAlreadyApproved(ApprovalRequest $request, User $actor): bool
    {
        return $request->actions()
            ->where('action', 'approve')
            ->where('actor_id', $actor->id)
            ->exists();
    }
}
