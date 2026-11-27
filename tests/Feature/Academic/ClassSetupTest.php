<?php

namespace Tests\Feature\Academic;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\User;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassSetupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RolesAndPermissionsSeeder::class,
            SettingsSeeder::class,
            AcademicStructureSeeder::class,
        ]);
    }

    public function test_academic_structure_is_seeded(): void
    {
        $this->assertGreaterThanOrEqual(11, SchoolClass::query()->count());
        $this->assertDatabaseHas('sections', ['name' => 'A']);
        $this->assertDatabaseHas('subjects', ['code' => 'HIN']);
    }

    public function test_principal_can_add_section(): void
    {
        $principal = User::factory()->role('principal')->create();
        $class = SchoolClass::query()->where('code', 'C1')->firstOrFail();
        $sessionId = AcademicSession::query()->current()->value('id');

        $this->actingAs($principal)
            ->post(route('sections.store'), [
                'academic_session_id' => $sessionId,
                'school_class_id' => $class->id,
                'name' => 'B',
                'capacity' => 35,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('sections', [
            'school_class_id' => $class->id,
            'name' => 'B',
        ]);
    }
}
