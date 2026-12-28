<?php

namespace App\Http\Controllers\Accounts;

use App\Http\Controllers\Controller;
use App\Models\Vendor;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VendorController extends Controller
{
    public function index(): View
    {
        return view('accounts.vendors', ['vendors' => Vendor::query()->orderBy('name')->paginate(30)]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        $vendor = Vendor::query()->create($this->validated($request) + ['is_active' => true]);
        $auditLogger->log('accounts', 'vendor.create', $vendor);

        return back()->with('success', 'Vendor added.');
    }

    public function update(Request $request, Vendor $vendor, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $this->validated($request) + ['is_active' => $request->boolean('is_active')];
        $old = $vendor->only(array_keys($data));
        $vendor->update($data);
        $auditLogger->log('accounts', 'vendor.update', $vendor, $old, $vendor->only(array_keys($data)));

        return back()->with('success', 'Vendor saved.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:120'],
            'gstin' => ['nullable', 'string', 'max:20'],
            'address' => ['nullable', 'string', 'max:500'],
        ]);
    }
}
