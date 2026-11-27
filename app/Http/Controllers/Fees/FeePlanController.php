<?php

namespace App\Http\Controllers\Fees;

use App\Http\Controllers\Controller;
use App\Models\AcademicSession;
use App\Models\FeeHead;
use App\Models\FeePlan;
use App\Models\SchoolClass;
use App\Services\AuditLogger;
use App\Services\FeeStructureService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use RuntimeException;

class FeePlanController extends Controller
{
    public function index(Request $request): View
    {
        $sessionId = $this->sessionId($request);

        $plans = FeePlan::query()
            ->with(['schoolClass', 'academicSession', 'creator', 'items.feeHead'])
            ->where('academic_session_id', $sessionId)
            ->latest()
            ->paginate(20);

        return view('fees.plans.index', compact('plans', 'sessionId'));
    }

    public function create(Request $request, FeeStructureService $structures): View
    {
        $structures->ensureDefaultHeads();
        $sessionId = $this->sessionId($request);

        return view('fees.plans.create', [
            'sessionId' => $sessionId,
            'classes' => SchoolClass::query()->where('is_active', true)->orderBy('sort_order')->get(),
            'heads' => FeeHead::query()->where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function store(Request $request, FeeStructureService $structures): RedirectResponse
    {
        $structures->ensureDefaultHeads();

        $data = $request->validate([
            'school_class_id' => ['required', 'exists:school_classes,id'],
            'name' => ['nullable', 'string', 'max:120'],
            'amounts' => ['required', 'array'],
            'amounts.*' => ['nullable', 'numeric', 'min:0'],
            'late_fee_type' => ['required', 'in:none,fixed,per_day'],
            'late_fee_amount' => ['nullable', 'numeric', 'min:0'],
            'grace_days' => ['nullable', 'integer', 'min:0'],
            'late_fee_cap' => ['nullable', 'numeric', 'min:0'],
        ]);

        $heads = FeeHead::query()->where('is_active', true)->get()->keyBy('id');
        $items = [];
        $recurringTotal = 0.0;
        $oneTimeFixedItems = [];

        foreach ($data['amounts'] as $headId => $rawAmount) {
            $amount = round((float) $rawAmount, 2);
            if ($amount <= 0) {
                continue;
            }

            $head = $heads->get((int) $headId);
            if (! $head) {
                continue;
            }

            $item = [
                'fee_head_id' => (int) $head->id,
                'amount' => $amount,
                'is_optional' => (bool) $head->is_optional,
                'is_one_time' => (bool) $head->is_one_time,
            ];
            $items[] = $item;

            if ($head->is_optional) {
                continue;
            }

            if ($head->is_one_time) {
                $oneTimeFixedItems[] = $item;
            } else {
                $recurringTotal = round($recurringTotal + $amount, 2);
            }
        }

        if ($items === []) {
            return back()->withInput()->withErrors(['amounts' => 'Enter at least one fee amount for this class plan.']);
        }

        if ($recurringTotal <= 0 && $oneTimeFixedItems === []) {
            return back()->withInput()->withErrors(['amounts' => 'Add at least one fixed (compulsory) fee amount.']);
        }

        $sessionId = $this->sessionId($request);
        $year = (int) Carbon::parse(
            AcademicSession::query()->find($sessionId)?->starts_on ?? now('Asia/Kolkata'),
        )->format('Y');

        $instalmentMeta = [
            ['name' => 'Apr Quarter', 'due_on' => sprintf('%d-04-15', $year)],
            ['name' => 'Aug Quarter', 'due_on' => sprintf('%d-08-15', $year)],
            ['name' => 'Dec Quarter', 'due_on' => sprintf('%d-12-15', $year)],
        ];

        $third = $recurringTotal > 0 ? round($recurringTotal / 3, 2) : 0.0;
        $remainder = $recurringTotal > 0 ? round($recurringTotal - ($third * 2), 2) : 0.0;

        $recurringHeads = collect($items)->filter(fn (array $item): bool => ! $item['is_optional'] && ! $item['is_one_time'])->values();
        $optionalItems = collect($items)->filter(fn (array $item): bool => $item['is_optional'])->values();

        $instalmentPayload = [];
        foreach ($instalmentMeta as $index => $inst) {
            $shareItems = [];

            if ($index === 0) {
                foreach ($oneTimeFixedItems as $oneTime) {
                    $shareItems[] = [
                        'fee_head_id' => $oneTime['fee_head_id'],
                        'amount' => $oneTime['amount'],
                    ];
                }
            }

            if ($recurringTotal > 0 && $recurringHeads->isNotEmpty()) {
                $share = $index === 2 ? $remainder : $third;
                // Split recurring proportionally across heads for this quarter.
                $allocated = 0.0;
                foreach ($recurringHeads as $rIndex => $headItem) {
                    $ratio = $headItem['amount'] / $recurringTotal;
                    $part = $rIndex === $recurringHeads->count() - 1
                        ? round($share - $allocated, 2)
                        : round($share * $ratio, 2);
                    $allocated = round($allocated + $part, 2);
                    $shareItems[] = [
                        'fee_head_id' => $headItem['fee_head_id'],
                        'amount' => $part,
                    ];
                }
            }

            if ($index === 0) {
                foreach ($optionalItems as $optional) {
                    // Optional annual amount billed in first instalment if opted later / for estimate.
                    $shareItems[] = [
                        'fee_head_id' => $optional['fee_head_id'],
                        'amount' => $optional['amount'],
                    ];
                }
            }

            if ($shareItems === []) {
                continue;
            }

            $instalmentPayload[] = [
                'name' => $inst['name'],
                'due_on' => $inst['due_on'],
                'sequence' => $index + 1,
                'items' => $shareItems,
            ];
        }

        if ($instalmentPayload === []) {
            return back()->withInput()->withErrors(['amounts' => 'Could not build instalments from the entered amounts.']);
        }

        $plan = $structures->createDraft([
            'academic_session_id' => $sessionId,
            'school_class_id' => (int) $data['school_class_id'],
            'name' => $data['name'] ?: 'Session fee plan',
            'late_fee_type' => $data['late_fee_type'],
            'late_fee_amount' => $data['late_fee_amount'] ?? 0,
            'grace_days' => $data['grace_days'] ?? 0,
            'late_fee_cap' => $data['late_fee_cap'] ?? null,
            'items' => $items,
            'instalments' => $instalmentPayload,
        ], $request->user());

        return redirect()->route('fees.plans.index')->with('success', 'Draft fee plan saved with fixed and optional heads.');
    }

    public function edit(Request $request, FeePlan $plan): View
    {
        abort_unless($plan->academic_session_id === $this->sessionId($request), 404);
        abort_unless($plan->isDraft(), 403);

        $plan->load(['items.feeHead', 'instalments.items.feeHead']);

        return view('fees.plans.edit', compact('plan'));
    }

    public function update(Request $request, FeePlan $plan, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($plan->academic_session_id === $this->sessionId($request), 404);
        abort_unless($plan->isDraft(), 403);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'late_fee_type' => ['required', 'in:none,fixed,per_day'],
            'late_fee_amount' => ['nullable', 'numeric', 'min:0'],
            'grace_days' => ['nullable', 'integer', 'min:0'],
            'late_fee_cap' => ['nullable', 'numeric', 'min:0'],
        ]);

        $old = $plan->only(['name', 'late_fee_type', 'late_fee_amount', 'grace_days', 'late_fee_cap']);

        $plan->update([
            'name' => $data['name'],
            'late_fee_type' => $data['late_fee_type'],
            'late_fee_amount' => $data['late_fee_amount'] ?? 0,
            'grace_days' => $data['grace_days'] ?? 0,
            'late_fee_cap' => $data['late_fee_cap'] ?? null,
        ]);

        $auditLogger->log('fees', 'plan.update', $plan, $old, $plan->fresh()->only(array_keys($old)));

        return redirect()->route('fees.plans.index')->with('success', 'Draft fee plan updated.');
    }

    public function submit(Request $request, FeePlan $plan, FeeStructureService $structures): RedirectResponse
    {
        abort_unless($plan->academic_session_id === $this->sessionId($request), 404);

        try {
            $structures->submitForPublish($plan, $request->user());
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Fee plan submitted for approval.');
    }

    public function destroy(Request $request, FeePlan $plan, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($plan->academic_session_id === $this->sessionId($request), 404);
        abort_unless($request->user()?->hasPermission('fees.structure.prepare'), 403);

        if (! $plan->isDraft()) {
            return back()->withErrors(['plan' => 'Only draft plans can be deleted. Archive published plans instead.']);
        }

        if ($plan->studentFeeAccounts()->exists()) {
            return back()->withErrors(['plan' => 'This draft is linked to student fee accounts and cannot be deleted.']);
        }

        $auditLogger->log('fees', 'plan.delete', $plan, [
            'name' => $plan->name,
            'school_class_id' => $plan->school_class_id,
        ]);

        $plan->delete();

        return redirect()->route('fees.plans.index')->with('success', 'Draft fee plan deleted.');
    }

    public function archive(Request $request, FeePlan $plan, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($plan->academic_session_id === $this->sessionId($request), 404);
        abort_unless(
            $request->user()?->hasPermission('fees.structure.prepare')
            || $request->user()?->hasPermission('fees.structure.approve')
            || $request->user()?->isManagement(),
            403
        );

        if ($plan->status === FeePlan::STATUS_ARCHIVED) {
            return back()->with('success', 'Plan is already archived.');
        }

        if ($plan->isDraft()) {
            return back()->withErrors(['plan' => 'Delete draft plans instead of archiving them.']);
        }

        $old = ['status' => $plan->status];
        $plan->update(['status' => FeePlan::STATUS_ARCHIVED]);
        $auditLogger->log('fees', 'plan.archive', $plan, $old, ['status' => FeePlan::STATUS_ARCHIVED]);

        return back()->with('success', 'Fee plan archived. Existing student invoices stay in history.');
    }

    private function sessionId(Request $request): int
    {
        return (int) ($request->session()->get('academic_session_id')
            ?? AcademicSession::query()->current()->value('id'));
    }
}
