<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('holidays')) {
            Schema::create('holidays', function (Blueprint $table) {
                $table->id();
                $table->foreignId('academic_session_id')->nullable()->constrained()->nullOnDelete();
                $table->string('title');
                $table->string('title_hi')->nullable();
                $table->date('holiday_date');
                $table->date('ends_on')->nullable();
                $table->string('type', 30)->default('public');
                $table->boolean('is_active')->default(true);
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['holiday_date', 'is_active']);
            });
        }

        if (! Schema::hasTable('certificates')) {
            Schema::create('certificates', function (Blueprint $table) {
                $table->id();
                $table->string('type', 40);
                $table->string('certificate_no')->unique();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->foreignId('academic_session_id')->nullable()->constrained()->nullOnDelete();
                $table->string('status', 20)->default('issued');
                $table->date('issued_on');
                $table->string('purpose')->nullable();
                $table->json('payload')->nullable();
                $table->string('file_path')->nullable();
                $table->string('verify_token', 64)->unique();
                $table->foreignId('issued_by')->constrained('users')->cascadeOnDelete();
                $table->timestamp('cancelled_at')->nullable();
                $table->text('cancel_reason')->nullable();
                $table->timestamps();
                $table->index(['type', 'issued_on']);
                $table->index(['student_id', 'type']);
            });
        }

        if (! Schema::hasTable('bug_reports')) {
            Schema::create('bug_reports', function (Blueprint $table) {
                $table->id();
                $table->string('title');
                $table->text('steps')->nullable();
                $table->string('severity', 20)->default('normal');
                $table->string('status', 20)->default('open');
                $table->string('screenshot_path')->nullable();
                $table->foreignId('reported_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('bug_reports');
        Schema::dropIfExists('certificates');
        Schema::dropIfExists('holidays');
    }
};
