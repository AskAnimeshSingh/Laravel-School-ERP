<?php

namespace App\Services;

use App\Models\ApprovalRequest;
use App\Models\FeeHead;
use App\Models\FeeInstalment;
use App\Models\FeeInvoice;
use App\Models\FeeInvoiceItem;
use App\Models\FeePlan;
use App\Models\Student;
use App\Models\StudentFeeAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class FeeStructureService
{
    public function __construct(
        private ApprovalEngine $approvals,
        private AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array{academic_session_id:int, school_class_id:int, name:string, late_fee_type?:string, late_fee_amount?:float|int|string, grace_days?:int, late_fee_cap?:float|int|string|null, items:list<array{fee_head_id:int, amount:float|int|string}>, instalments:list<array{name:string, due_on:string, sequence?:int, items:list<array{fee_head_id:int, amount:float|int|string}>}>}  $data
     */
    public function createDraft(array $data, User $actor): FeePlan
    {
        return DB::transaction(function () use ($data, $actor): FeePlan {
            $plan = FeePlan::query()->create([
                'academic_session_id' => $data['academic_session_id'],
                'school_class_id' => $data['school_class_id'],
                'name' => $data['name'],
                'status' => FeePlan::STATUS_DRAFT,
                'late_fee_type' => $data['late_fee_type'] ?? FeePlan::LATE_FEE_NONE,
                'late_fee_amount' => $data['late_fee_amount'] ?? 0,
                'grace_days' => $data['grace_days'] ?? 0,
                'late_fee_cap' => $data['late_fee_cap'] ?? null,
                'created_by' => $actor->id,
            ]);

            foreach ($data['items'] as $item) {
                $plan->items()->create([
                    'fee_head_id' => $item['fee_head_id'],
                    'amount' => $item['amount'],
                    'is_optional' => (bool) ($item['is_optional'] ?? false),
                    'is_one_time' => (bool) ($item['is_one_time'] ?? false),
                ]);
            }

            foreach ($data['instalments'] as $index => $instalmentData) {
                /** @var FeeInstalment $instalment */
                $instalment = $plan->instalments()->create([
                    'name' => $instalmentData['name'],
                    'due_on' => $instalmentData['due_on'],
                    'sequence' => $instalmentData['sequence'] ?? ($index + 1),
                ]);

                foreach ($instalmentData['items'] as $item) {
                    $instalment->items()->create([
                        'fee_head_id' => $item['fee_head_id'],
                        'amount' => $item['amount'],
                    ]);
                }
            }

            $this->auditLogger->log('fees', 'structure.draft', $plan, null, [
                'name' => $plan->name,
                'class_id' => $plan->school_class_id,
            ]);

            return $plan->load(['items', 'instalments.items']);
        });
    }

    public function submitForPublish(FeePlan $plan, User $actor): ApprovalRequest
    {
        $this->assertNoOtherPublishedPlan($plan);

        if (! $plan->isDraft()) {
            throw new RuntimeException('Only draft fee plans can be submitted for publish.');
        }

        if ($plan->instalments()->count() === 0 || $plan->items()->count() === 0) {
            throw new RuntimeException('Fee plan needs heads and instalments before publish.');
        }

        $plan->status = FeePlan::STATUS_PENDING_APPROVAL;
        $plan->save();

        $approval = $this->approvals->create(
            ApprovalRequest::TYPE_FEE_STRUCTURE_PUBLISH,
            'Publish fee plan: '.$plan->name,
            $actor,
            $plan,
            (float) $plan->items()->sum('amount'),
            false,
            ['fee_plan_id' => $plan->id],
            ApprovalRequest::STATUS_PENDING_APPROVAL,
        );

        $this->auditLogger->log('fees', 'structure.submit', $plan, null, null, null, $approval->reference());

        return $approval;
    }

    public function approveAndPublish(ApprovalRequest $approval, User $actor, ?string $note = null): FeePlan
    {
        if ($approval->type !== ApprovalRequest::TYPE_FEE_STRUCTURE_PUBLISH) {
            throw new RuntimeException('Not a fee structure publish request.');
        }

        if (! $actor->isManagement() && ! $actor->hasPermission('fees.structure.approve')) {
            throw new RuntimeException('Not allowed to approve fee structure.');
        }

        $planId = (int) ($approval->payload['fee_plan_id'] ?? $approval->subject_id);

        $pending = FeePlan::query()->findOrFail($planId);
        if ($pending->status !== FeePlan::STATUS_PENDING_APPROVAL) {
            throw new RuntimeException('This fee plan is no longer awaiting approval.');
        }
        $this->assertNoOtherPublishedPlan($pending);

        DB::transaction(function () use ($approval, $actor, $note, $planId): void {
            $this->approvals->approve($approval, $actor, $note, false);
            $this->approvals->execute($approval->fresh(), $actor, $note, function () use ($planId): void {
                $this->publishPlan(FeePlan::query()->with(['instalments.items', 'items'])->findOrFail($planId));
            });
        });

        return FeePlan::query()->with(['instalments.items', 'items'])->findOrFail($planId);
    }

    /** A second published plan for the same class would bill every student twice. */
    private function assertNoOtherPublishedPlan(FeePlan $plan): void
    {
        $exists = FeePlan::query()
            ->where('academic_session_id', $plan->academic_session_id)
            ->where('school_class_id', $plan->school_class_id)
            ->where('status', FeePlan::STATUS_PUBLISHED)
            ->whereKeyNot($plan->id)
            ->exists();

        if ($exists) {
            throw new RuntimeException('This class already has a published fee plan for the session.');
        }
    }

    public function publishPlan(FeePlan $plan): FeePlan
    {
        return DB::transaction(function () use ($plan): FeePlan {
            $plan->status = FeePlan::STATUS_PUBLISHED;
            $plan->published_at = now();
            $plan->save();

            $students = Student::query()
                ->active()
                ->where('academic_session_id', $plan->academic_session_id)
                ->where('school_class_id', $plan->school_class_id)
                ->get();

            foreach ($students as $student) {
                $this->ensureAccountAndInvoices($student, $plan);
            }

            $this->auditLogger->log('fees', 'structure.publish', $plan);
            app(Notifier::class)->guardiansOf($students->pluck('id'), 'Fee schedule published', 'New fee invoices are in the parent portal.', 'fees.invoice');

            return $plan->fresh(['items', 'instalments.items']);
        });
    }

    /**
     * @param  list<int>  $includeOptionalHeadIds  Optional fee heads opted in at admission/enquiry.
     */
    public function ensureAccountAndInvoices(Student $student, FeePlan $plan, array $includeOptionalHeadIds = []): StudentFeeAccount
    {
        $account = StudentFeeAccount::query()->firstOrCreate(
            [
                'student_id' => $student->id,
                'academic_session_id' => $plan->academic_session_id,
            ],
            [
                'fee_plan_id' => $plan->id,
                'opening_balance' => 0,
                'status' => 'active',
            ],
        );

        if (! $account->fee_plan_id) {
            $account->fee_plan_id = $plan->id;
            $account->save();
        }

        // A student already billed from another plan this session is not billed again.
        if ((int) $account->fee_plan_id !== (int) $plan->id && $account->invoices()->exists()) {
            return $account->fresh(['invoices.items']);
        }

        $plan->loadMissing(['instalments.items.feeHead', 'items']);
        $includeOptionalHeadIds = array_map('intval', $includeOptionalHeadIds);

        foreach ($plan->instalments as $instalment) {
            $exists = FeeInvoice::query()
                ->where('student_fee_account_id', $account->id)
                ->where('fee_instalment_id', $instalment->id)
                ->exists();

            if ($exists) {
                continue;
            }

            $billableItems = $instalment->items->filter(function ($item) use ($includeOptionalHeadIds, $plan): bool {
                $planItem = $plan->items->firstWhere('fee_head_id', $item->fee_head_id);
                $isOptional = (bool) ($planItem?->is_optional || $item->feeHead?->is_optional);

                if (! $isOptional) {
                    return true;
                }

                return in_array((int) $item->fee_head_id, $includeOptionalHeadIds, true);
            })->values();

            if ($billableItems->isEmpty()) {
                continue;
            }

            $original = round((float) $billableItems->sum('amount'), 2);
            $invoice = FeeInvoice::query()->create([
                'student_fee_account_id' => $account->id,
                'academic_session_id' => $plan->academic_session_id,
                'student_id' => $student->id,
                'fee_instalment_id' => $instalment->id,
                'invoice_no' => $this->nextInvoiceNo($plan->academic_session_id),
                'due_on' => $instalment->due_on,
                'status' => FeeInvoice::STATUS_OPEN,
                'original_amount' => $original,
                'waived_amount' => 0,
                'paid_amount' => 0,
                'late_fee_amount' => 0,
                'outstanding_amount' => $original,
            ]);

            foreach ($billableItems as $item) {
                FeeInvoiceItem::query()->create([
                    'fee_invoice_id' => $invoice->id,
                    'fee_head_id' => $item->fee_head_id,
                    'description' => $item->feeHead?->name_en,
                    'original_amount' => $item->amount,
                    'waived_amount' => 0,
                    'payable_amount' => $item->amount,
                ]);
            }
        }

        return $account->fresh(['invoices.items']);
    }

    public function ensureDefaultHeads(): void
    {
        $heads = [
            ['code' => 'ADMISSION', 'name_en' => 'Admission Fee', 'name_hi' => 'प्रवेश शुल्क', 'sort_order' => 10, 'is_optional' => false, 'is_one_time' => true],
            ['code' => 'CAUTION', 'name_en' => 'Caution Deposit (Refundable)', 'name_hi' => 'सावधानी जमा', 'sort_order' => 15, 'is_optional' => false, 'is_one_time' => true],
            ['code' => 'TUITION', 'name_en' => 'Tuition Fee', 'name_hi' => 'शिक्षण शुल्क', 'sort_order' => 20, 'is_optional' => false, 'is_one_time' => false],
            ['code' => 'ANNUAL', 'name_en' => 'Annual Fee', 'name_hi' => 'वार्षिक शुल्क', 'sort_order' => 30, 'is_optional' => false, 'is_one_time' => true],
            ['code' => 'EXAM', 'name_en' => 'Exam Fee', 'name_hi' => 'परीक्षा शुल्क', 'sort_order' => 40, 'is_optional' => false, 'is_one_time' => true],
            ['code' => 'DEVELOPMENT', 'name_en' => 'Development Fee', 'name_hi' => 'विकास शुल्क', 'sort_order' => 50, 'is_optional' => false, 'is_one_time' => true],
            ['code' => 'TRANSPORT', 'name_en' => 'Transport Fee', 'name_hi' => 'परिवहन शुल्क', 'sort_order' => 60, 'is_optional' => true, 'is_one_time' => false],
            ['code' => 'ACTIVITY', 'name_en' => 'Activity / Sports Fee', 'name_hi' => 'गतिविधि शुल्क', 'sort_order' => 70, 'is_optional' => true, 'is_one_time' => false],
            ['code' => 'OTHER', 'name_en' => 'Other Fee', 'name_hi' => 'अन्य शुल्क', 'sort_order' => 90, 'is_optional' => true, 'is_one_time' => false],
        ];

        foreach ($heads as $head) {
            FeeHead::query()->updateOrCreate(
                ['code' => $head['code']],
                $head + ['is_active' => true],
            );
        }
    }

    private function nextInvoiceNo(int $sessionId): string
    {
        $count = NumberSequence::next('invoice:'.$sessionId, FeeInvoice::query()->where('academic_session_id', $sessionId)->count());

        return sprintf('INV/%d/%05d', $sessionId, $count);
    }
}
