<?php

namespace App\Http\Controllers\Approvals;

use App\Http\Controllers\Controller;
use App\Models\ApprovalRequest;
use App\Models\FeePlan;
use App\Services\Accounts\ExpenseService;
use App\Services\Accounts\PurchaseRequestService;
use App\Services\Accounts\ReimbursementService;
use App\Services\ApprovalEngine;
use App\Services\Exams\MarksService;
use App\Services\FeeCollectionService;
use App\Services\FeeRefundService;
use App\Services\FeeStructureService;
use App\Services\FeeWaiverService;
use App\Services\Staff\LeaveService;
use App\Services\Staff\SalaryService;
use App\Services\Staff\StaffService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ApprovalController extends Controller
{
    public function index(Request $request): View
    {
        $history = $request->query('view') === 'history';

        $openStatuses = [
            ApprovalRequest::STATUS_PENDING_APPROVAL,
            ApprovalRequest::STATUS_PENDING_VERIFY,
            ApprovalRequest::STATUS_PENDING_RECOMMEND,
            ApprovalRequest::STATUS_PENDING_SECOND_APPROVAL,
            ApprovalRequest::STATUS_PENDING,
            ApprovalRequest::STATUS_PENDING_EXECUTION,
            ApprovalRequest::STATUS_RETURNED,
        ];

        $requests = ApprovalRequest::query()
            ->with(['creator', 'subject'])
            ->when($history, fn ($q) => $q->whereNotIn('status', $openStatuses), fn ($q) => $q->whereIn('status', $openStatuses))
            ->latest()
            ->paginate(30)
            ->withQueryString();

        return view('approvals.index', compact('requests', 'history'));
    }

    public function returnForCorrection(Request $request, ApprovalRequest $approvalRequest, ApprovalEngine $engine): RedirectResponse
    {
        $note = $request->validate(['note' => ['required', 'string', 'max:500']])['note'];

        return $this->attempt(fn () => $engine->returnForCorrection($approvalRequest, $request->user(), $note), 'Returned for correction.');
    }

    public function resubmit(Request $request, ApprovalRequest $approvalRequest, ApprovalEngine $engine): RedirectResponse
    {
        $note = $request->validate(['note' => ['required', 'string', 'max:500']])['note'];

        return $this->attempt(fn () => $engine->resubmit($approvalRequest, $request->user(), $note), 'Sent again for approval.');
    }

    public function cancel(Request $request, ApprovalRequest $approvalRequest, ApprovalEngine $engine): RedirectResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;

        return $this->attempt(fn () => $engine->cancel($approvalRequest, $request->user(), $note), 'Request cancelled.');
    }

    /**
     * @param  callable(): mixed  $action
     */
    private function attempt(callable $action, string $success): RedirectResponse
    {
        try {
            $action();
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', $success);
    }

    public function show(ApprovalRequest $approvalRequest): View
    {
        $approval = $approvalRequest;
        $approval->load(['creator', 'actions.actor', 'subject']);

        $feePlan = null;
        if ($approval->type === ApprovalRequest::TYPE_FEE_STRUCTURE_PUBLISH) {
            $planId = (int) ($approval->payload['fee_plan_id'] ?? $approval->subject_id);
            $feePlan = FeePlan::query()->with(['schoolClass', 'items.feeHead', 'instalments'])->find($planId);
        }

        return view('approvals.show', [
            'approval' => $approval,
            'feePlan' => $feePlan,
        ]);
    }

    public function approve(
        Request $request,
        ApprovalRequest $approvalRequest,
        FeeStructureService $structures,
        FeeWaiverService $waivers,
        FeeRefundService $refunds,
        ReimbursementService $reimbursements,
        PurchaseRequestService $purchases,
        ExpenseService $expenses,
        StaffService $staffAppointments,
        LeaveService $leave,
        SalaryService $salary,
    ): RedirectResponse {
        $approval = $approvalRequest;
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;

        try {
            match (true) {
                $approval->type === ApprovalRequest::TYPE_FEE_STRUCTURE_PUBLISH => $structures->approveAndPublish($approval, $request->user(), $note),
                in_array($approval->type, [ApprovalRequest::TYPE_FEE_WAIVER, ApprovalRequest::TYPE_SCHOLARSHIP], true) => $waivers->approve($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_REFUND => $refunds->approve($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_PAYMENT_REVERSAL => app(FeeCollectionService::class)->approveReversal($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_RESULT_CORRECTION => app(MarksService::class)->applyCorrection($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_REIMBURSEMENT && $approval->status === ApprovalRequest::STATUS_PENDING_RECOMMEND => $reimbursements->recommend($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_REIMBURSEMENT => $reimbursements->approve($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_PURCHASE && $approval->status === ApprovalRequest::STATUS_PENDING_RECOMMEND => $purchases->recommend($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_PURCHASE => $purchases->approve($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_EXPENSE => $expenses->approve($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_STAFF_APPOINTMENT && $approval->status === ApprovalRequest::STATUS_PENDING_VERIFY => $staffAppointments->verifyViaApproval($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_STAFF_APPOINTMENT && $approval->status === ApprovalRequest::STATUS_PENDING_RECOMMEND => $staffAppointments->recommendViaApproval($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_STAFF_APPOINTMENT => $staffAppointments->approveAppointmentViaApproval($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_LEAVE => $leave->approve($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_SALARY_REVISION => $salary->approveRevision($approval, $request->user(), $note),
                default => throw new RuntimeException('This approval type cannot be approved here yet.'),
            };
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('approvals.index')->with('success', 'Request approved.');
    }

    public function execute(
        Request $request,
        ApprovalRequest $approvalRequest,
        FeeRefundService $refunds,
    ): RedirectResponse {
        $approval = $approvalRequest;
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:100'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            if ($approval->type !== ApprovalRequest::TYPE_REFUND) {
                throw new RuntimeException('Execution is not supported for this approval type here.');
            }

            $refunds->execute($approval, $request->user(), $data['reference'], $data['note'] ?? null);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('approvals.show', $approval)->with('success', 'Refund executed.');
    }

    public function reject(
        Request $request,
        ApprovalRequest $approvalRequest,
        ApprovalEngine $engine,
        FeeWaiverService $waivers,
        FeeRefundService $refunds,
        ReimbursementService $reimbursements,
        PurchaseRequestService $purchases,
        ExpenseService $expenses,
        StaffService $staffAppointments,
        LeaveService $leave,
        SalaryService $salary,
    ): RedirectResponse {
        $approval = $approvalRequest;
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;

        try {
            match (true) {
                in_array($approval->type, [ApprovalRequest::TYPE_FEE_WAIVER, ApprovalRequest::TYPE_SCHOLARSHIP], true) => $waivers->reject($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_REFUND => $refunds->reject($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_REIMBURSEMENT => $reimbursements->reject($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_PURCHASE => $purchases->reject($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_EXPENSE => $expenses->reject($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_STAFF_APPOINTMENT => $staffAppointments->rejectAppointment($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_LEAVE => $leave->reject($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_SALARY_REVISION => $salary->rejectRevision($approval, $request->user(), $note),
                $approval->type === ApprovalRequest::TYPE_FEE_STRUCTURE_PUBLISH => (function () use ($approval, $engine, $request, $note): void {
                    $engine->reject($approval, $request->user(), $note);
                    $planId = (int) ($approval->payload['fee_plan_id'] ?? $approval->subject_id);
                    FeePlan::query()->whereKey($planId)->update(['status' => FeePlan::STATUS_DRAFT]);
                })(),
                default => $engine->reject($approval, $request->user(), $note),
            };
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('approvals.index')->with('success', 'Request rejected.');
    }
}
