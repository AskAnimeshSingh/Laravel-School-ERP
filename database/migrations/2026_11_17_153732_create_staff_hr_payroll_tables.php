<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('staff')) {
            Schema::create('staff', function (Blueprint $table) {
                $table->id();
                $table->string('employee_code')->unique();
                $table->string('first_name');
                $table->string('middle_name')->nullable();
                $table->string('last_name')->nullable();
                $table->string('gender', 20)->nullable();
                $table->date('date_of_birth')->nullable();
                $table->string('phone')->nullable();
                $table->string('email')->nullable();
                $table->string('designation')->nullable();
                $table->string('department')->nullable();
                $table->date('joining_date')->nullable();
                $table->string('employment_type', 30)->default('permanent');
                $table->string('status', 30)->default('draft');
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('approval_request_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('photo_path')->nullable();
                $table->text('address')->nullable();
                $table->text('qualifications')->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('appointed_at')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'department']);
            });
        }

        if (! Schema::hasTable('staff_documents')) {
            Schema::create('staff_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
                $table->string('doc_type', 60);
                $table->string('title')->nullable();
                $table->string('path');
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('staff_attendances')) {
            Schema::create('staff_attendances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
                $table->date('attendance_date');
                $table->string('status', 20);
                $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('remarks')->nullable();
                $table->timestamps();
                $table->unique(['staff_id', 'attendance_date'], 'staff_att_unique');
                $table->index(['attendance_date', 'status']);
            });
        }

        if (! Schema::hasTable('leave_balances')) {
            Schema::create('leave_balances', function (Blueprint $table) {
                $table->id();
                $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
                $table->unsignedSmallInteger('year');
                $table->string('leave_type', 30)->default('casual');
                $table->decimal('allocated', 8, 2)->default(12);
                $table->decimal('used', 8, 2)->default(0);
                $table->timestamps();
                $table->unique(['staff_id', 'year', 'leave_type'], 'leave_bal_unique');
            });
        }

        if (! Schema::hasTable('leave_requests')) {
            Schema::create('leave_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('leave_type', 30)->default('casual');
                $table->date('starts_on');
                $table->date('ends_on');
                $table->decimal('days', 8, 2);
                $table->string('status', 30)->default('pending');
                $table->text('reason')->nullable();
                $table->foreignId('approval_request_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('decided_at')->nullable();
                $table->timestamps();
                $table->index(['status', 'starts_on']);
            });
        }

        if (! Schema::hasTable('salary_structures')) {
            Schema::create('salary_structures', function (Blueprint $table) {
                $table->id();
                $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
                $table->decimal('basic', 12, 2)->default(0);
                $table->decimal('hra', 12, 2)->default(0);
                $table->decimal('allowances', 12, 2)->default(0);
                $table->decimal('deductions', 12, 2)->default(0);
                $table->decimal('gross', 12, 2)->default(0);
                $table->decimal('net', 12, 2)->default(0);
                $table->string('status', 30)->default('active');
                $table->date('effective_from')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['staff_id', 'status']);
            });
        }

        if (! Schema::hasTable('salary_revisions')) {
            Schema::create('salary_revisions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
                $table->foreignId('salary_structure_id')->nullable()->constrained()->nullOnDelete();
                $table->decimal('basic', 12, 2);
                $table->decimal('hra', 12, 2)->default(0);
                $table->decimal('allowances', 12, 2)->default(0);
                $table->decimal('deductions', 12, 2)->default(0);
                $table->decimal('gross', 12, 2);
                $table->decimal('net', 12, 2);
                $table->date('effective_from');
                $table->string('status', 30)->default('pending');
                $table->text('reason')->nullable();
                $table->foreignId('approval_request_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('payroll_runs')) {
            Schema::create('payroll_runs', function (Blueprint $table) {
                $table->id();
                $table->unsignedSmallInteger('year');
                $table->unsignedTinyInteger('month');
                $table->string('status', 30)->default('draft');
                $table->decimal('total_gross', 14, 2)->default(0);
                $table->decimal('total_net', 14, 2)->default(0);
                $table->unsignedInteger('staff_count')->default(0);
                $table->foreignId('run_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('processed_at')->nullable();
                $table->timestamps();
                $table->unique(['year', 'month']);
            });
        }

        if (! Schema::hasTable('payslips')) {
            Schema::create('payslips', function (Blueprint $table) {
                $table->id();
                $table->foreignId('payroll_run_id')->constrained()->cascadeOnDelete();
                $table->foreignId('staff_id')->constrained('staff')->cascadeOnDelete();
                $table->decimal('basic', 12, 2)->default(0);
                $table->decimal('hra', 12, 2)->default(0);
                $table->decimal('allowances', 12, 2)->default(0);
                $table->decimal('deductions', 12, 2)->default(0);
                $table->decimal('gross', 12, 2)->default(0);
                $table->decimal('net', 12, 2)->default(0);
                $table->string('pdf_path')->nullable();
                $table->string('status', 30)->default('generated');
                $table->timestamps();
                $table->unique(['payroll_run_id', 'staff_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('payslips');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('salary_revisions');
        Schema::dropIfExists('salary_structures');
        Schema::dropIfExists('leave_requests');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('staff_attendances');
        Schema::dropIfExists('staff_documents');
        Schema::dropIfExists('staff');
    }
};
