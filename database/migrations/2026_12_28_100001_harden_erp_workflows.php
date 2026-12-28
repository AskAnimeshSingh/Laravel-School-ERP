<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('must_change_password')->default(false);
            $table->timestamp('locked_at')->nullable();
            $table->unsignedSmallInteger('failed_logins')->default(0);
        });

        Schema::create('number_sequences', function (Blueprint $table) {
            $table->string('key', 80)->primary();
            $table->unsignedBigInteger('value')->default(0);
        });

        Schema::create('student_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('reason', 500);
            $table->string('status', 20)->default('pending')->index();
            $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->string('decision_note', 500)->nullable();
            $table->timestamps();
        });

        Schema::table('academic_sessions', function (Blueprint $table) {
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
        });

        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->timestamp('received_at')->nullable();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('receipt_notes', 500)->nullable();
        });

        Schema::table('marks_entries', function (Blueprint $table) {
            $table->string('correction_reason', 500)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('marks_entries', fn (Blueprint $table) => $table->dropColumn('correction_reason'));
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->dropConstrainedForeignId('received_by');
            $table->dropColumn(['received_at', 'receipt_notes']);
        });
        Schema::table('academic_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('closed_by');
            $table->dropColumn('closed_at');
        });
        Schema::dropIfExists('student_leaves');
        Schema::dropIfExists('number_sequences');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn(['must_change_password', 'locked_at', 'failed_logins']));
    }
};
