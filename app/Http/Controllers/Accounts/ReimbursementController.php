<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\Reimbursement;
use App\Services\Accounts\ReimbursementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ReimbursementController extends Controller
{
    public function index(Request $request): View
    {
        $seesAll = $request->user()->hasAnyPermission('accounts.expense.manage', 'accounts.reimburse.approve');

        $reimbursements = Reimbursement::query()
            ->with(['claimant', 'approvalRequest'])
            ->when(! $seesAll, fn ($q) => $q->where('claimant_id', $request->user()->id))
            ->latest()
            ->paginate(25);

        return view('accounts.reimbursements.index', compact('reimbursements'));
    }

    public function create(): View
    {
        return view('accounts.reimbursements.create');
    }

    public function store(Request $request, ReimbursementService $reimbursements): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'category' => ['nullable', 'string', 'max:40'],
            'bill_no' => ['nullable', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'bill' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        try {
            $reimbursements->request($data, $request->user(), $request->file('bill'));
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('accounts.reimbursements.index')->with('success', 'Reimbursement submitted.');
    }

    public function pay(Request $request, Reimbursement $reimbursement, ReimbursementService $service): RedirectResponse
    {
        $data = $request->validate([
            'payment_reference' => ['required', 'string', 'max:100'],
        ]);

        try {
            $service->pay($reimbursement, $request->user(), $data['payment_reference']);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Reimbursement paid.');
    }
}
