<?php

namespace App\Http\Controllers\Fees;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\StudentFeeAccount;
use App\Services\FeeCollectionService;
use App\Services\FeeLedgerService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use RuntimeException;

class FeeCollectController extends Controller
{
    public function create(Request $request, FeeLedgerService $ledger): View
    {
        $sessionId = $this->sessionId($request);
        $student = null;
        $account = null;
        $outstanding = 0.0;

        $admission = $request->string('admission_no')->trim()->toString();
        if ($admission !== '') {
            $student = Student::query()->where('admission_no', $admission)->first();
            if ($student) {
                $account = StudentFeeAccount::query()
                    ->where('student_id', $student->id)
                    ->where('academic_session_id', $sessionId)
                    ->first();
                if ($account) {
                    $outstanding = $ledger->accountOutstanding($account);
                }
            }
        }

        $accounts = StudentFeeAccount::query()
            ->with(['student.schoolClass', 'student.section'])
            ->join('students', 'students.id', '=', 'student_fee_accounts.student_id')
            ->where('student_fee_accounts.academic_session_id', $sessionId)
            ->where('student_fee_accounts.status', StudentFeeAccount::STATUS_ACTIVE)
            ->when($request->integer('account_id'), fn ($q, $id) => $q->where('student_fee_accounts.id', $id))
            ->orderBy('students.admission_no')
            ->select('student_fee_accounts.*')
            ->limit(200)
            ->get();

        return view('fees.collect.create', [
            'sessionId' => $sessionId,
            'student' => $student,
            'account' => $account,
            'outstanding' => $outstanding,
            'accounts' => $accounts,
            'admission' => $admission,
            'paidOn' => now('Asia/Kolkata')->toDateString(),
        ]);
    }

    public function store(Request $request, FeeCollectionService $collections): RedirectResponse
    {
        $data = $request->validate([
            'student_fee_account_id' => ['required', 'exists:student_fee_accounts,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'mode' => ['required', 'in:cash,upi,bank,cheque'],
            'paid_on' => ['required', 'date'],
            'reference_no' => ['nullable', 'string', 'max:80'],
            'cheque_no' => ['nullable', 'string', 'max:40'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $payment = $collections->collect([
                'student_fee_account_id' => (int) $data['student_fee_account_id'],
                'amount' => $data['amount'],
                'mode' => $data['mode'],
                'paid_on' => Carbon::parse($data['paid_on'], 'Asia/Kolkata')->toDateString(),
                'reference_no' => $data['reference_no'] ?? null,
                'cheque_no' => $data['cheque_no'] ?? null,
                'notes' => $data['notes'] ?? null,
            ], $request->user());
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        $receipt = $payment->receipt?->receipt_no ?? $payment->id;

        return redirect()->route('fees.collect.create')->with('success', "Payment recorded. Receipt {$receipt}.");
    }

    public function reverse(Request $request, FeePayment $payment, FeeCollectionService $collections): RedirectResponse
    {
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        try {
            $collections->reverse($payment, $request->user(), $data['reason']);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Payment reversed.');
    }

    private function sessionId(Request $request): int
    {
        return (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));
    }
}
