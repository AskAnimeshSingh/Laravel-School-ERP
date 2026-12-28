<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\PurchaseRequest;
use App\Models\Vendor;
use App\Services\Accounts\PurchaseRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

class PurchaseRequestController extends Controller
{
    public function index(): View
    {
        $purchases = PurchaseRequest::query()
            ->with(['requester', 'approvalRequest', 'vendor'])
            ->latest()
            ->paginate(25);

        return view('accounts.purchases.index', compact('purchases'));
    }

    public function create(): View
    {
        $vendors = Vendor::query()->where('is_active', true)->orderBy('name')->get();

        return view('accounts.purchases.create', compact('vendors'));
    }

    public function store(Request $request, PurchaseRequestService $purchases): RedirectResponse
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:1000'],
            'estimated_amount' => ['nullable', 'numeric', 'min:0'],
            'is_emergency' => ['sometimes', 'boolean'],
            'vendor_id' => ['nullable', 'exists:vendors,id'],
            'vendor_name' => ['nullable', 'string', 'max:200'],
            'quote_amount' => ['nullable', 'numeric', 'min:0'],
            'quote' => ['nullable', 'file', 'max:5120', 'mimes:jpg,jpeg,png,webp,pdf'],
        ]);

        try {
            $purchase = $purchases->createDraft([
                'title' => $data['title'],
                'description' => $data['description'] ?? null,
                'estimated_amount' => $data['estimated_amount'] ?? 0,
                'is_emergency' => (bool) ($data['is_emergency'] ?? false),
                'vendor_id' => $data['vendor_id'] ?? null,
            ], $request->user());

            if (! empty($data['quote_amount'])) {
                $purchases->addQuotation($purchase, [
                    'vendor_id' => $data['vendor_id'] ?? null,
                    'vendor_name' => $data['vendor_name'] ?? null,
                    'amount' => $data['quote_amount'],
                ], $request->file('quote'));
            }
        } catch (RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('accounts.purchases.show', $purchase)->with('success', 'Purchase draft saved.');
    }

    public function show(PurchaseRequest $purchaseRequest): View
    {
        $purchase = $purchaseRequest;
        $purchase->load(['requester', 'approvalRequest.actions.actor', 'quotations.vendor', 'vendor']);
        $canSubmit = $purchase->status === PurchaseRequest::STATUS_DRAFT;
        $canExecute = $purchase->status === PurchaseRequest::STATUS_APPROVED;

        return view('accounts.purchases.show', compact('purchase', 'canSubmit', 'canExecute'));
    }

    public function submit(PurchaseRequest $purchaseRequest, Request $request, PurchaseRequestService $service): RedirectResponse
    {
        try {
            $service->submit($purchaseRequest, $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Submitted for approval.');
    }

    public function receive(Request $request, PurchaseRequest $purchaseRequest, PurchaseRequestService $service): RedirectResponse
    {
        $data = $request->validate(['receipt_notes' => ['required', 'string', 'max:500']]);

        try {
            $service->receive($purchaseRequest, $request->user(), $data['receipt_notes']);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Goods recorded as received.');
    }

    public function execute(Request $request, PurchaseRequest $purchaseRequest, PurchaseRequestService $service): RedirectResponse
    {
        $data = $request->validate([
            'selected_quotation_id' => ['nullable', 'exists:purchase_quotations,id'],
        ]);

        try {
            $service->execute($purchaseRequest, $request->user(), $data['selected_quotation_id'] ?? null);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Purchase order issued.');
    }
}
