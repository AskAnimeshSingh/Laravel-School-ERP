<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_heads', function (Blueprint $table): void {
            if (! Schema::hasColumn('fee_heads', 'is_optional')) {
                $table->boolean('is_optional')->default(false)->after('is_active');
            }
            if (! Schema::hasColumn('fee_heads', 'is_one_time')) {
                $table->boolean('is_one_time')->default(false)->after('is_optional');
            }
        });

        Schema::table('fee_plan_items', function (Blueprint $table): void {
            if (! Schema::hasColumn('fee_plan_items', 'is_optional')) {
                $table->boolean('is_optional')->default(false)->after('amount');
            }
            if (! Schema::hasColumn('fee_plan_items', 'is_one_time')) {
                $table->boolean('is_one_time')->default(false)->after('is_optional');
            }
        });

        Schema::table('enquiries', function (Blueprint $table): void {
            if (! Schema::hasColumn('enquiries', 'fee_estimate_snapshot')) {
                $table->json('fee_estimate_snapshot')->nullable()->after('notes');
            }
        });
    }

    public function down(): void
    {
        Schema::table('fee_heads', function (Blueprint $table): void {
            if (Schema::hasColumn('fee_heads', 'is_one_time')) {
                $table->dropColumn('is_one_time');
            }
            if (Schema::hasColumn('fee_heads', 'is_optional')) {
                $table->dropColumn('is_optional');
            }
        });

        Schema::table('fee_plan_items', function (Blueprint $table): void {
            if (Schema::hasColumn('fee_plan_items', 'is_one_time')) {
                $table->dropColumn('is_one_time');
            }
            if (Schema::hasColumn('fee_plan_items', 'is_optional')) {
                $table->dropColumn('is_optional');
            }
        });

        Schema::table('enquiries', function (Blueprint $table): void {
            if (Schema::hasColumn('enquiries', 'fee_estimate_snapshot')) {
                $table->dropColumn('fee_estimate_snapshot');
            }
        });
    }
};
