<?php

namespace Tests\Feature\Students;

use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentProfileTest extends TestCase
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

    public function test_office_can_update_and_archive_student(): void
    {
        $office = User::factory()->role('office')->create();
        $student = Student::factory()->create();

        $this->actingAs($office)
            ->put(route('students.update', $student), [
                'middle_name' => 'Updated',
                'blood_group' => 'O+',
                'school_class_id' => $student->school_class_id,
                'academic_session_id' => $student->academic_session_id,
                'guardian_name' => 'Guardian',
                'guardian_mobile' => '9876543210',
            ])
            ->assertRedirect(route('students.show', $student));

        $this->assertSame('Updated', $student->fresh()->middle_name);
        $this->assertSame('O+', $student->fresh()->blood_group);

        $this->actingAs($office)
            ->post(route('students.archive', $student))
            ->assertRedirect(route('students.index'));

        $this->assertSame('archived', $student->fresh()->status);
        $this->assertNotNull($student->fresh()->archived_at);
    }

    public function test_student_export_csv_is_available(): void
    {
        $user = User::factory()->role('principal')->create();
        Student::factory()->create();

        $this->actingAs($user)
            ->get(route('students.export'))
            ->assertOk()
            ->assertHeader('content-disposition');
    }
}
