<?php

namespace Tests\Feature\Holidays;

use App\Models\User;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HolidayCalendarTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class, AcademicStructureSeeder::class]);
    }

    public function test_principal_can_create_holiday_and_see_on_index(): void
    {
        $principal = User::factory()->role('principal')->create();
        $date = now()->addDays(10)->toDateString();

        $this->actingAs($principal)
            ->post(route('holidays.store'), [
                'title' => 'Staff training day',
                'title_hi' => 'कर्मचारी प्रशिक्षण',
                'holiday_date' => $date,
            ])
            ->assertRedirect(route('holidays.index'));

        $this->assertDatabaseHas('holidays', ['title' => 'Staff training day']);

        $month = (int) date('n', strtotime($date));
        $year = (int) date('Y', strtotime($date));

        $this->actingAs($principal)
            ->get(route('holidays.index', ['month' => $month, 'year' => $year]))
            ->assertOk()
            ->assertSee('Staff training day', false);
    }
}
