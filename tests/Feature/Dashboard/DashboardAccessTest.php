<?php

namespace Tests\Feature\Dashboard;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\SidebarItemsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardAccessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class,
            SidebarItemsSeeder::class,
            SettingsSeeder::class,
        ]);
    }

    public function test_management_can_view_dashboard(): void
    {
        $user = User::factory()->role('management_1')->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Dashboard');
    }

    public function test_teacher_sidebar_hides_fee_management_without_permission(): void
    {
        $user = User::factory()->role('teacher')->create();

        $this->actingAs($user)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('Fee Management');
    }
}
