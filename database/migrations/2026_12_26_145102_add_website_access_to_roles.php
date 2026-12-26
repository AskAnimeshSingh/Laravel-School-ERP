<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Adds the website permission and sidebar entry to an existing install
     * without re-syncing any role's other permissions.
     */
    public function up(): void
    {
        $now = now();

        DB::table('permissions')->insertOrIgnore([
            'key' => 'website.manage', 'group' => 'website', 'name' => 'Manage public website',
            'created_at' => $now, 'updated_at' => $now,
        ]);

        $permissionId = DB::table('permissions')->where('key', 'website.manage')->value('id');

        foreach (DB::table('roles')->whereIn('code', ['principal', 'office', 'it'])->pluck('id') as $roleId) {
            DB::table('role_permission')->insertOrIgnore(['role_id' => $roleId, 'permission_id' => $permissionId]);
        }

        DB::table('sidebar_items')->insertOrIgnore([
            'key' => 'website', 'label_en' => 'Website CMS', 'label_hi' => 'वेबसाइट', 'icon' => 'layers',
            'route_name' => 'admin.website.index', 'permission_key' => 'website.manage', 'sort_order' => 155,
            'is_active' => true, 'is_phase_gated' => false, 'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('sidebar_items')->where('key', 'website')->delete();
        DB::table('permissions')->where('key', 'website.manage')->delete();
    }
};
