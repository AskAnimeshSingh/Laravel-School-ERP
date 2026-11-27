<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table) {
            if (! Schema::hasColumn('enquiries', 'application_step')) {
                $table->unsignedTinyInteger('application_step')->default(1)->after('status');
            }
            if (! Schema::hasColumn('enquiries', 'workflow_stage')) {
                $table->string('workflow_stage', 40)->default('enquiry')->after('application_step');
            }
            if (! Schema::hasColumn('enquiries', 'first_name')) {
                $table->string('first_name')->nullable()->after('student_name');
                $table->string('middle_name')->nullable()->after('first_name');
                $table->string('last_name')->nullable()->after('middle_name');
            }
            if (! Schema::hasColumn('enquiries', 'blood_group')) {
                $table->string('blood_group', 10)->nullable();
                $table->string('religion', 40)->nullable();
                $table->string('category', 40)->nullable();
                $table->string('aadhaar_last4', 4)->nullable();
                $table->string('photo_path')->nullable();
            }
            if (! Schema::hasColumn('enquiries', 'section_id')) {
                $table->foreignId('section_id')->nullable()->after('school_class_id')->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('enquiries', 'mother_name')) {
                $table->string('mother_name')->nullable();
                $table->string('mother_mobile', 20)->nullable();
                $table->string('father_name')->nullable();
                $table->string('father_mobile', 20)->nullable();
                $table->string('emergency_contact_name')->nullable();
                $table->string('emergency_contact_mobile', 20)->nullable();
                $table->string('emergency_contact_relation', 40)->nullable();
            }
            if (! Schema::hasColumn('enquiries', 'village_city')) {
                $table->string('village_city')->nullable();
                $table->string('district')->nullable();
                $table->string('state')->nullable();
                $table->string('pincode', 10)->nullable();
            }
            if (! Schema::hasColumn('enquiries', 'documents_verified_at')) {
                $table->timestamp('office_checked_at')->nullable();
                $table->foreignId('office_checked_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('documents_verified_at')->nullable();
                $table->foreignId('documents_verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('submitted_at')->nullable();
                $table->timestamp('waiting_listed_at')->nullable();
                $table->text('decision_notes')->nullable();
            }
        });

        if (! Schema::hasTable('enquiry_documents')) {
            Schema::create('enquiry_documents', function (Blueprint $table) {
                $table->id();
                $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
                $table->string('doc_type', 60);
                $table->string('title')->nullable();
                $table->string('path');
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->boolean('is_verified')->default(false);
                $table->timestamps();
            });
        }

        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'emergency_contact_name')) {
                $table->string('emergency_contact_name')->nullable()->after('pincode');
                $table->string('emergency_contact_mobile', 20)->nullable()->after('emergency_contact_name');
                $table->string('emergency_contact_relation', 40)->nullable()->after('emergency_contact_mobile');
            }
            if (! Schema::hasColumn('students', 'withdrawal_date')) {
                $table->date('withdrawal_date')->nullable();
                $table->string('withdrawal_reason')->nullable();
                $table->string('transfer_to_school')->nullable();
            }
        });

        if (! Schema::hasTable('student_correction_requests')) {
            Schema::create('student_correction_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('student_id')->constrained()->cascadeOnDelete();
                $table->string('field_key');
                $table->text('old_value')->nullable();
                $table->text('new_value')->nullable();
                $table->text('reason');
                $table->string('document_path')->nullable();
                $table->string('status', 30)->default('pending');
                $table->boolean('requires_management')->default(false);
                $table->foreignId('requested_by')->constrained('users')->cascadeOnDelete();
                $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('approval_request_id')->nullable()->constrained()->nullOnDelete();
                $table->timestamp('applied_at')->nullable();
                $table->timestamps();
                $table->index(['student_id', 'status']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('student_correction_requests');
        Schema::dropIfExists('enquiry_documents');

        Schema::table('students', function (Blueprint $table) {
            foreach (['emergency_contact_name', 'emergency_contact_mobile', 'emergency_contact_relation', 'withdrawal_date', 'withdrawal_reason', 'transfer_to_school'] as $col) {
                if (Schema::hasColumn('students', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
