<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('export_logs')) {
            Schema::create('export_logs', function (Blueprint $table) {
                $table->id();
                $table->string('module', 60);
                $table->string('report_key', 80);
                $table->string('format', 20)->default('csv');
                $table->unsignedInteger('row_count')->default(0);
                $table->string('file_path')->nullable();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->json('filters')->nullable();
                $table->timestamps();
                $table->index(['module', 'created_at']);
            });
        }

        if (! Schema::hasTable('import_batches')) {
            Schema::create('import_batches', function (Blueprint $table) {
                $table->id();
                $table->string('module', 60);
                $table->string('source_name')->nullable();
                $table->string('file_path')->nullable();
                $table->string('status', 30)->default('uploaded');
                $table->boolean('is_dry_run')->default(true);
                $table->unsignedInteger('total_rows')->default(0);
                $table->unsignedInteger('valid_rows')->default(0);
                $table->unsignedInteger('invalid_rows')->default(0);
                $table->unsignedInteger('committed_rows')->default(0);
                $table->json('summary')->nullable();
                $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
                $table->timestamp('committed_at')->nullable();
                $table->timestamps();
                $table->index(['module', 'status']);
            });
        }

        if (! Schema::hasTable('import_rows')) {
            Schema::create('import_rows', function (Blueprint $table) {
                $table->id();
                $table->foreignId('import_batch_id')->constrained()->cascadeOnDelete();
                $table->unsignedInteger('row_number');
                $table->json('payload')->nullable();
                $table->string('status', 20)->default('pending');
                $table->text('error_message')->nullable();
                $table->timestamps();
                $table->index(['import_batch_id', 'status']);
            });
        }

        if (! Schema::hasTable('report_definitions')) {
            Schema::create('report_definitions', function (Blueprint $table) {
                $table->id();
                $table->string('key')->unique();
                $table->string('module', 60);
                $table->string('name');
                $table->string('name_hi')->nullable();
                $table->string('permission_key')->nullable();
                $table->string('category', 40)->default('operational');
                $table->boolean('supports_export')->default(true);
                $table->boolean('is_active')->default(true);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('import_rows');
        Schema::dropIfExists('import_batches');
        Schema::dropIfExists('export_logs');
        Schema::dropIfExists('report_definitions');
    }
};
