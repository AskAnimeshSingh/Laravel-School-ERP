<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\FeePayment;
use App\Models\Refund;
use App\Models\Student;
use App\Services\Accounts\RefundService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class RefundController extends Controller
{
    public function index(Request $request): View
    {
        $refunds = Refund::query()
            ->with(['student.schoolClass', 'feePayment', 'approvalRequest', 'requester'])
            ->latest()
            ->paginate(25);

        return view('accounts.refunds.index', compact('refunds'));
    }

    public function create(Request $request): View
    {
        $paymentId = $request->integer('payment_id');
        $payment = $paymentId ? FeePayment::query()->with('student.schoolClass')->find($paymentId) : null;
        $admission = $request->string('admission_no')->trim()->toString();
        $student = null;
        $payments = collect();

        if ($admission !== '') {
            $student = Student::query()->where('admission_no', $admission)->first();
            if ($student) {
                $payments = FeePayment::query()
                    ->where('student_id', $student->id)
                    ->where('status', FeePayment::STATUS_POSTED)
                    ->latest()
                    ->limit(20)
                    ->get();
            }
        }

        return view('accounts.refunds.create', [
            'payment' => $payment,
            'admission' => $admission,
            'student' => $student,
            'payments' => $payments,
        ]);
    }

    public function store(Request $request, RefundService $refunds): RedirectResponse
    {
        $data = $request->validate([
            'fee_payment_id' => ['required', 'exists:fee_payments,id'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'type' => ['required', 'in:excess,duplicate,admission_cancel,withdrawal,other'],
            'reason' => ['required', 'string', 'max:500'],
            'requires_dual_approval' => ['sometimes', 'boolean'],
        ]);

        try {
            $refunds->request([
                'fee_payment_id' => (int) $data['fee_payment_id'],
                'amount' => $data['amount'],
                'type' => $data['type'],
                'reason' => $data['reason'],
                'requires_dual_approval' => (bool) ($data['requires_dual_approval'] ?? false),
            ], $request->user());
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('accounts.refunds.index')->with('success', 'Refund request submitted.');
    }

    public function show(Refund $refund): View
    {
        $refund->load(['student.schoolClass', 'feePayment.receipt', 'approvalRequest.actions.actor', 'requester', 'executor']);

        return view('accounts.refunds.show', compact('refund'));
    }

    public function execute(Request $request, Refund $refund, RefundService $refunds): RedirectResponse
    {
        $data = $request->validate([
            'reference' => ['required', 'string', 'max:100'],
        ]);

        $approval = $refund->approvalRequest;
        if (! $approval) {
            return back()->with('error', 'No approval linked to this refund.');
        }

        try {
            $refunds->execute($approval, $request->user(), $data['reference']);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('accounts.refunds.show', $refund)->with('success', 'Refund executed.');
    }
}
