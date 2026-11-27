<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('refunds')) {
            Schema::create('refunds', function (Blueprint $table) {
                $table->id();
                $table->foreignId('fee_payment_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
                $table->string('type', 40)->default('excess');
                $table->decimal('amount', 12, 2);
                $table->string('status', 30)->default('pending');
                $table->foreignId('approval_request_id')->nullable()->constrained()->nullOnDelete();
                $table->string('execution_reference')->nullable();
                $table->string('refund_receipt_no')->nullable()->unique();
                $table->text('reason')->nullable();
                $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('executed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('executed_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasTable('reimbursements')) {
            Schema::create('reimbursements', function (Blueprint $table) {
                $table->id();
                $table->foreignId('claimant_id')->constrained('users')->cascadeOnDelete();
                $table->string('category', 40)->default('travel');
                $table->string('title');
                $table->decimal('amount', 12, 2);
                $table->date('expense_date');
                $table->string('bill_no')->nullable();
                $table->string('bill_path')->nullable();
                $table->string('status', 30)->default('pending');
                $table->foreignId('approval_request_id')->nullable()->constrained()->nullOnDelete();
                $table->string('voucher_no')->nullable()->unique();
                $table->string('payment_reference')->nullable();
                $table->text('notes')->nullable();
                $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('paid_at')->nullable();
                $table->timestamps();
                $table->index(['claimant_id', 'status']);
                $table->unique(['claimant_id', 'bill_no'], 'reimb_claimant_bill_unique');
            });
        }

        if (! Schema::hasTable('vendors')) {
            Schema::create('vendors', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->string('gstin')->nullable();
                $table->text('address')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('purchase_requests')) {
            Schema::create('purchase_requests', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('description')->nullable();
                $table->decimal('estimated_amount', 12, 2)->default(0);
                $table->string('status', 30)->default('draft');
                $table->boolean('is_emergency')->default(false);
                $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('approval_request_id')->nullable()->constrained()->nullOnDelete();
                $table->string('po_number')->nullable()->unique();
                $table->timestamp('goods_received_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasTable('purchase_quotations')) {
            Schema::create('purchase_quotations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('purchase_request_id')->constrained()->cascadeOnDelete();
                $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
                $table->string('vendor_name')->nullable();
                $table->decimal('amount', 12, 2);
                $table->string('quote_path')->nullable();
                $table->boolean('is_selected')->default(false);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('expenses')) {
            Schema::create('expenses', function (Blueprint $table) {
                $table->id();
                $table->foreignId('purchase_request_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('vendor_id')->nullable()->constrained()->nullOnDelete();
                $table->string('category', 40)->default('general');
                $table->string('title');
                $table->decimal('amount', 12, 2);
                $table->date('expense_date');
                $table->string('status', 30)->default('pending');
                $table->foreignId('approval_request_id')->nullable()->constrained()->nullOnDelete();
                $table->string('payment_reference')->nullable();
                $table->foreignId('recorded_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('paid_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('paid_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
                $table->index(['expense_date', 'status']);
            });
        }

        if (! Schema::hasTable('examinations')) {
            Schema::create('examinations', function (Blueprint $table) {
                $table->id();
                $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
                $table->string('name');
                $table->string('name_hi')->nullable();
                $table->string('exam_type', 30)->default('term');
                $table->date('starts_on')->nullable();
                $table->date('ends_on')->nullable();
                $table->string('status', 30)->default('draft');
                $table->boolean('uses_descriptive_grades')->default(false);
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->unique(['academic_session_id', 'name']);
            });
        }

        if (! Schema::hasTable('exam_subjects')) {
            Schema::create('exam_subjects', function (Blueprint $table) {
                $table->id();
                $table->foreignId('examination_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->decimal('max_marks', 8, 2)->default(100);
                $table->decimal('pass_marks', 8, 2)->default(33);
                $table->boolean('is_descriptive')->default(false);
                $table->timestamps();
                $table->unique(['examination_id', 'subject_id', 'school_class_id'], 'exam_subj_unique');
            });
        }

        if (! Schema::hasTable('marks_entries')) {
            Schema::create('marks_entries', function (Blueprint $table) {
                $table->id();
                $table->foreignId('examination_id')->constrained()->cascadeOnDelete();
                $table->foreignId('exam_subject_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->decimal('marks_obtained', 8, 2)->nullable();
                $table->string('grade', 10)->nullable();
                $table->text('descriptive_remark')->nullable();
                $table->string('status', 30)->default('draft');
                $table->unsignedInteger('version')->default(1);
                $table->foreignId('entered_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->unique(['exam_subject_id', 'student_id', 'version'], 'marks_subj_student_ver_unique');
                $table->index(['examination_id', 'status']);
            });
        }

        if (! Schema::hasTable('report_cards')) {
            Schema::create('report_cards', function (Blueprint $table) {
                $table->id();
                $table->foreignId('examination_id')->constrained()->cascadeOnDelete();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
                $table->string('pdf_path')->nullable();
                $table->string('status', 30)->default('draft');
                $table->timestamp('published_at')->nullable();
                $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->unique(['examination_id', 'student_id']);
            });
        }

        if (! Schema::hasTable('homeworks')) {
            Schema::create('homeworks', function (Blueprint $table) {
                $table->id();
                $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
                $table->string('title');
                $table->text('description')->nullable();
                $table->date('due_on');
                $table->string('status', 30)->default('draft');
                $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
                $table->index(['due_on', 'status']);
            });
        }

        if (! Schema::hasTable('homework_attachments')) {
            Schema::create('homework_attachments', function (Blueprint $table) {
                $table->id();
                $table->foreignId('homework_id')->constrained('homeworks')->cascadeOnDelete();
                $table->string('path');
                $table->string('original_name')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('timetable_slots')) {
            Schema::create('timetable_slots', function (Blueprint $table) {
                $table->id();
                $table->foreignId('academic_session_id')->constrained()->cascadeOnDelete();
                $table->foreignId('school_class_id')->constrained('school_classes')->cascadeOnDelete();
                $table->foreignId('section_id')->constrained()->cascadeOnDelete();
                $table->foreignId('subject_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
                $table->unsignedTinyInteger('day_of_week');
                $table->unsignedTinyInteger('period_number');
                $table->time('starts_at')->nullable();
                $table->time('ends_at')->nullable();
                $table->string('status', 30)->default('draft');
                $table->timestamps();
                $table->unique(['section_id', 'day_of_week', 'period_number'], 'tt_section_day_period_unique');
                $table->index(['teacher_id', 'day_of_week', 'period_number'], 'tt_teacher_day_period_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('timetable_slots');
        Schema::dropIfExists('homework_attachments');
        Schema::dropIfExists('homeworks');
        Schema::dropIfExists('report_cards');
        Schema::dropIfExists('marks_entries');
        Schema::dropIfExists('exam_subjects');
        Schema::dropIfExists('examinations');
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('purchase_quotations');
        Schema::dropIfExists('purchase_requests');
        Schema::dropIfExists('vendors');
        Schema::dropIfExists('reimbursements');
        Schema::dropIfExists('refunds');
    }
};
