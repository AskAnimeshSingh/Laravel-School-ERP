<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use App\Services\SettingsService;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Database\Seeders\SidebarItemsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingsUpdateTest extends TestCase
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

    public function test_management_can_update_school_identity(): void
    {
        $user = User::factory()->role('management_1')->create();

        $this->actingAs($user)
            ->post(route('settings.identity'), [
                'name_en' => 'Updated Demo School',
                'name_hi' => 'अपडेटेड स्कूल',
                'short_name' => 'UDS',
                'address' => 'Ramnagar',
                'phone' => '9999999999',
                'email' => 'office@school.test',
            ])
            ->assertRedirect();

        $this->assertSame(
            'Updated Demo School',
            app(SettingsService::class)->get('identity', 'name_en'),
        );
    }

    public function test_teacher_cannot_update_identity(): void
    {
        $user = User::factory()->role('teacher')->create();

        $this->actingAs($user)
            ->post(route('settings.identity'), [
                'name_en' => 'Hacked School',
            ])
            ->assertForbidden();
    }
}
