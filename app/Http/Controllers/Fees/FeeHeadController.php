<?php

namespace App\Http\Controllers\Fees;

use App\Http\Controllers\Controller;
use App\Models\FeeHead;
use App\Services\AuditLogger;
use App\Services\FeeStructureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeHeadController extends Controller
{
    public function index(FeeStructureService $structures): View
    {
        $structures->ensureDefaultHeads();

        $heads = FeeHead::query()->orderBy('sort_order')->orderBy('name_en')->get();

        return view('fees.heads.index', compact('heads'));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:30', 'alpha_dash', 'unique:fee_heads,code'],
            'name_en' => ['required', 'string', 'max:120'],
            'name_hi' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_optional' => ['sometimes', 'boolean'],
            'is_one_time' => ['sometimes', 'boolean'],
        ]);

        FeeHead::query()->create([
            'code' => strtoupper($data['code']),
            'name_en' => $data['name_en'],
            'name_hi' => $data['name_hi'] ?? $data['name_en'],
            'sort_order' => $data['sort_order'] ?? 100,
            'is_optional' => $request->boolean('is_optional'),
            'is_one_time' => $request->boolean('is_one_time'),
            'is_active' => true,
        ]);

        return back()->with('success', 'Fee head added.');
    }

    public function edit(FeeHead $head): View
    {
        return view('fees.heads.edit', ['head' => $head]);
    }

    public function update(Request $request, FeeHead $head, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validate([
            'name_en' => ['required', 'string', 'max:120'],
            'name_hi' => ['nullable', 'string', 'max:120'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
            'is_optional' => ['sometimes', 'boolean'],
            'is_one_time' => ['sometimes', 'boolean'],
        ]);

        $old = $head->only(['name_en', 'name_hi', 'sort_order', 'is_active', 'is_optional', 'is_one_time']);

        $head->update([
            'name_en' => $data['name_en'],
            'name_hi' => $data['name_hi'] ?? $data['name_en'],
            'sort_order' => $data['sort_order'] ?? $head->sort_order,
            'is_active' => $request->boolean('is_active'),
            'is_optional' => $request->boolean('is_optional'),
            'is_one_time' => $request->boolean('is_one_time'),
        ]);

        $auditLogger->log('fees', 'head.update', $head, $old, $head->fresh()->only(array_keys($old)));

        return redirect()->route('fees.heads.index')->with('success', 'Fee head updated.');
    }
}
