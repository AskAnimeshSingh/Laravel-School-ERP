<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A rejected claim may be sent again with the same bill, which the unique index forbade.
        if (Schema::hasIndex('reimbursements', 'reimb_claimant_bill_unique')) {
            Schema::table('reimbursements', function (Blueprint $table) {
                $table->index('claimant_id', 'reimb_claimant_index');
                $table->dropUnique('reimb_claimant_bill_unique');
            });
        }

        // Screens that existed but had no way in from the menu. Empty on a fresh install, where the seeder adds them.
        if (DB::table('sidebar_items')->doesntExist()) {
            return;
        }

        foreach ([
            ['homework', 'Homework', 'गृहकार्य', 'book', 'homework.index', 'homework.manage', 62],
            ['timetable', 'Timetable', 'समय सारणी', 'calendar', 'timetable.index', 'classes.view', 64],
            ['claims', 'Reimbursements', 'प्रतिपूर्ति', 'rupee', 'accounts.reimbursements.index', 'accounts.reimburse.request', 92],
        ] as [$key, $english, $hindi, $icon, $route, $permission, $order]) {
            DB::table('sidebar_items')->insertOrIgnore([
                'key' => $key,
                'label_en' => $english,
                'label_hi' => $hindi,
                'icon' => $icon,
                'route_name' => $route,
                'permission_key' => $permission,
                'sort_order' => $order,
                'is_active' => true,
                'is_phase_gated' => false,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('sidebar_items')->whereIn('key', ['homework', 'timetable', 'claims'])->delete();
    }
};
