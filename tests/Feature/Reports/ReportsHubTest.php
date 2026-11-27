<?php

namespace Tests\Feature\Reports;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\Reports\ReportCatalogService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportsHubTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class]);
        app(ReportCatalogService::class)->ensureDefaults();
    }

    public function test_authorized_user_can_open_reports_hub(): void
    {
        $principal = User::factory()->role('principal')->create();

        $this->actingAs($principal)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('Reports Hub');
    }

    public function test_user_with_academic_only_does_not_see_financial_reports(): void
    {
        $teacher = User::factory()->role('teacher')->create();
        $permissionId = Permission::query()->where('key', 'reports.academic')->value('id');
        $role = Role::query()->where('code', 'teacher')->firstOrFail();
        $role->permissions()->syncWithoutDetaching([$permissionId]);
        $teacher->clearPermissionCache();

        $this->actingAs($teacher)
            ->get(route('reports.index'))
            ->assertOk()
            ->assertSee('academic.student_strength')
            ->assertDontSee('fees.defaulters');
    }
}
