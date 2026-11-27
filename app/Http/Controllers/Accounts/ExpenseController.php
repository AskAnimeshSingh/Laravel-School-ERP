<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\PurchaseRequest;
use App\Models\Vendor;
use App\Services\Accounts\ExpenseService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class ExpenseController extends Controller
{
    public function index(): View
    {
        $expenses = Expense::query()
            ->with(['recorder', 'vendor', 'approvalRequest', 'purchaseRequest'])
            ->latest()
            ->paginate(25);

        return view('accounts.expenses.index', compact('expenses'));
    }

    public function create(Request $request): View
    {
        $vendors = Vendor::query()->where('is_active', true)->orderBy('name')->get();
        $purchases = PurchaseRequest::query()
            ->where('status', PurchaseRequest::STATUS_EXECUTED)
            ->latest()
            ->limit(50)
            ->get();

        return view('accounts.expenses.create', [
            'vendors' => $vendors,
            'purchases' => $purchases,
            'purchaseId' => $request->integer('purchase_id'),
        ]);
    }

    public function store(Request $request, ExpenseService $expenses): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'expense_date' => ['required', 'date'],
            'category' => ['nullable', 'string', 'max:40'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'purchase_request_id' => ['nullable', 'exists:purchase_requests,id'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $expenses->create($data, $request->user());
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('accounts.expenses.index')->with('success', 'Expense recorded.');
    }

    public function pay(Request $request, Expense $expense, ExpenseService $service): RedirectResponse
    {
        $data = $request->validate([
            'payment_reference' => ['required', 'string', 'max:100'],
        ]);

        try {
            $service->pay($expense, $request->user(), $data['payment_reference']);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Expense paid.');
    }
}
