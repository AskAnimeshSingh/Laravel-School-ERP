<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_heads', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->string('name_en');
            $table->string('name_hi')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('fee_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
            $table->string('name');
            $table->string('status', 30)->default('draft');
            $table->string('late_fee_type', 20)->default('none');
            $table->decimal('late_fee_amount', 12, 2)->default(0);
            $table->unsignedInteger('grace_days')->default(0);
            $table->decimal('late_fee_cap', 12, 2)->nullable();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['academic_session_id', 'school_class_id', 'name'], 'fee_plans_session_class_name_unique');
        });

        Schema::create('fee_plan_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_head_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->timestamps();

            $table->unique(['fee_plan_id', 'fee_head_id']);
        });

        Schema::create('fee_instalments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_plan_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->date('due_on');
            $table->unsignedInteger('sequence');
            $table->timestamps();
        });

        Schema::create('fee_instalment_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_instalment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_head_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->timestamps();

            $table->unique(['fee_instalment_id', 'fee_head_id']);
        });

        Schema::create('student_fee_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('opening_balance', 12, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->timestamps();

            $table->unique(['student_id', 'academic_session_id']);
        });

        Schema::create('fee_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_fee_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_instalment_id')->nullable()->constrained()->nullOnDelete();
            $table->string('invoice_no')->unique();
            $table->date('due_on');
            $table->string('status', 20)->default('open');
            $table->decimal('original_amount', 12, 2);
            $table->decimal('waived_amount', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('late_fee_amount', 12, 2)->default(0);
            $table->decimal('outstanding_amount', 12, 2);
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['student_id', 'status']);
            $table->index('due_on');
        });

        Schema::create('fee_invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_head_id')->constrained()->cascadeOnDelete();
            $table->string('description')->nullable();
            $table->decimal('original_amount', 12, 2);
            $table->decimal('waived_amount', 12, 2)->default(0);
            $table->decimal('payable_amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_fee_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->string('mode', 20);
            $table->decimal('amount', 12, 2);
            $table->string('reference_no')->nullable();
            $table->string('cheque_no')->nullable();
            $table->string('cheque_status', 20)->nullable();
            $table->date('paid_on');
            $table->string('status', 20)->default('posted');
            $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
            $table->text('notes')->nullable();
            $table->timestamp('reversed_at')->nullable();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reverse_reason')->nullable();
            $table->timestamps();

            $table->index(['paid_on', 'mode']);
            $table->index('student_id');
        });

        Schema::create('fee_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_invoice_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('fee_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_payment_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('receipt_no')->unique();
            $table->dateTime('issued_at');
            $table->foreignId('issued_by')->constrained('users')->cascadeOnDelete();
            $table->string('pdf_path')->nullable();
            $table->boolean('is_reversed')->default(false);
            $table->timestamps();
        });

        Schema::create('fee_adjustments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_fee_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
            $table->string('type', 30);
            $table->decimal('amount', 12, 2);
            $table->string('status', 20)->default('pending');
            $table->date('effective_from')->nullable();
            $table->date('effective_to')->nullable();
            $table->unsignedBigInteger('approval_request_id')->nullable();
            $table->foreignId('fee_invoice_id')->nullable()->constrained()->nullOnDelete();
            $table->text('reason')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->index(['student_id', 'status']);
        });

        Schema::create('daily_cash_closings', function (Blueprint $table) {
            $table->id();
            $table->date('closing_date')->unique();
            $table->decimal('cash_total', 12, 2);
            $table->decimal('upi_total', 12, 2);
            $table->decimal('bank_total', 12, 2);
            $table->decimal('cheque_total', 12, 2);
            $table->decimal('grand_total', 12, 2);
            $table->unsignedInteger('receipt_count');
            $table->foreignId('closed_by')->constrained('users')->cascadeOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('approval_requests', function (Blueprint $table) {
            $table->id();
            $table->string('type');
            $table->string('subject_type')->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('title');
            $table->string('status', 30)->default('draft');
            $table->decimal('amount', 12, 2)->nullable();
            $table->boolean('requires_dual_approval')->default(false);
            $table->unsignedInteger('dual_approvals_count')->default(0);
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->string('current_step')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['type', 'status']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('approval_actions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')->constrained()->cascadeOnDelete();
            $table->string('action');
            $table->foreignId('actor_id')->constrained('users')->cascadeOnDelete();
            $table->text('decision_note')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['approval_request_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('approval_actions');
        Schema::dropIfExists('approval_requests');
        Schema::dropIfExists('daily_cash_closings');
        Schema::dropIfExists('fee_adjustments');
        Schema::dropIfExists('fee_receipts');
        Schema::dropIfExists('fee_payment_allocations');
        Schema::dropIfExists('fee_payments');
        Schema::dropIfExists('fee_invoice_items');
        Schema::dropIfExists('fee_invoices');
        Schema::dropIfExists('student_fee_accounts');
        Schema::dropIfExists('fee_instalment_items');
        Schema::dropIfExists('fee_instalments');
        Schema::dropIfExists('fee_plan_items');
        Schema::dropIfExists('fee_plans');
        Schema::dropIfExists('fee_heads');
    }
};
