<?php

namespace App\Http\Controllers\Fees;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\ApprovalRequest;
use App\Models\FeeAdjustment;
use App\Models\Student;
use App\Models\StudentFeeAccount;
use App\Services\FeeWaiverService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class FeeWaiverController extends Controller
{
    public function index(Request $request): View
    {
        $sessionId = $this->sessionId($request);

        $waivers = FeeAdjustment::query()
            ->with(['student.schoolClass', 'approvalRequest', 'creator'])
            ->where('academic_session_id', $sessionId)
            ->whereIn('type', [FeeAdjustment::TYPE_WAIVER, FeeAdjustment::TYPE_SCHOLARSHIP, FeeAdjustment::TYPE_CONCESSION])
            ->latest()
            ->paginate(25);

        return view('fees.waivers.index', compact('waivers', 'sessionId'));
    }

    public function create(Request $request): View
    {
        $sessionId = $this->sessionId($request);
        $admission = $request->string('admission_no')->trim()->toString();
        $account = null;
        $student = null;

        if ($admission !== '') {
            $student = Student::query()->where('admission_no', $admission)->first();
            if ($student) {
                $account = StudentFeeAccount::query()
                    ->where('student_id', $student->id)
                    ->where('academic_session_id', $sessionId)
                    ->with('invoices')
                    ->first();
            }
        }

        return view('fees.waivers.create', [
            'sessionId' => $sessionId,
            'admission' => $admission,
            'student' => $student,
            'account' => $account,
        ]);
    }

    public function store(Request $request, FeeWaiverService $waivers): RedirectResponse
    {
        $data = $request->validate([
            'student_fee_account_id' => ['required', 'exists:student_fee_accounts,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'type' => ['nullable', 'in:waiver,scholarship,concession'],
            'reason' => ['required', 'string', 'max:500'],
            'fee_invoice_id' => ['nullable', 'exists:fee_invoices,id'],
        ]);

        try {
            $waivers->request([
                'student_fee_account_id' => (int) $data['student_fee_account_id'],
                'amount' => $data['amount'],
                'type' => $data['type'] ?? FeeAdjustment::TYPE_WAIVER,
                'reason' => $data['reason'],
                'fee_invoice_id' => $data['fee_invoice_id'] ?? null,
            ], $request->user());
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('fees.waivers.index')->with('success', 'Waiver request submitted for approval.');
    }

    public function verify(Request $request, ApprovalRequest $approvalRequest, FeeWaiverService $waivers): RedirectResponse
    {
        return $this->act($request, $approvalRequest, fn () => $waivers->verify($approvalRequest, $request->user(), $this->note($request)), 'Verified.');
    }

    public function recommend(Request $request, ApprovalRequest $approvalRequest, FeeWaiverService $waivers): RedirectResponse
    {
        return $this->act($request, $approvalRequest, fn () => $waivers->recommend($approvalRequest, $request->user(), $this->note($request)), 'Recommended.');
    }

    public function approve(Request $request, ApprovalRequest $approvalRequest, FeeWaiverService $waivers): RedirectResponse
    {
        return $this->act($request, $approvalRequest, fn () => $waivers->approve($approvalRequest, $request->user(), $this->note($request)), 'Waiver approved and applied.');
    }

    public function reject(Request $request, ApprovalRequest $approvalRequest, FeeWaiverService $waivers): RedirectResponse
    {
        return $this->act($request, $approvalRequest, fn () => $waivers->reject($approvalRequest, $request->user(), $this->note($request)), 'Waiver rejected.');
    }

    public function cancel(Request $request, FeeAdjustment $adjustment, FeeWaiverService $waivers): RedirectResponse
    {
        $reason = $request->validate(['reason' => ['required', 'string', 'max:500']])['reason'];

        try {
            $waivers->cancel($adjustment, $request->user(), $reason);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Concession cancelled. The dues are back on the ledger.');
    }

    private function note(Request $request): ?string
    {
        return $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;
    }

    /**
     * @param  callable(): mixed  $callback
     */
    private function act(Request $request, ApprovalRequest $approval, callable $callback, string $success): RedirectResponse
    {
        try {
            $callback();
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', $success);
    }

    private function sessionId(Request $request): int
    {
        return (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));
    }
}
