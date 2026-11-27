<?php

namespace Tests\Feature\Certificates;

use App\Models\Certificate;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class CertificateIssueTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolesAndPermissionsSeeder::class, SettingsSeeder::class, AcademicStructureSeeder::class]);
    }

    public function test_office_issues_bonafide_certificate_with_verify_and_file(): void
    {
        $office = User::factory()->role('office')->create();
        $student = Student::factory()->create();

        $this->actingAs($office)
            ->post(route('certificates.store'), [
                'student_id' => $student->id,
                'type' => Certificate::TYPE_BONAFIDE,
                'purpose' => 'Scholarship',
            ])
            ->assertRedirect();

        $certificate = Certificate::query()->where('student_id', $student->id)->firstOrFail();
        $this->assertNotEmpty($certificate->certificate_no);
        $this->assertStringContainsString('BNF/', $certificate->certificate_no);
        $this->assertNotEmpty($certificate->file_path);
        $this->assertTrue(File::isFile(public_path($certificate->file_path)));

        $this->get(route('certificates.verify', $certificate->verify_token))
            ->assertOk()
            ->assertSee($student->fullName(), false);
    }

    public function test_cancel_marks_certificate_cancelled(): void
    {
        $office = User::factory()->role('office')->create();
        $student = Student::factory()->create();

        $this->actingAs($office)
            ->post(route('certificates.store'), [
                'student_id' => $student->id,
                'type' => Certificate::TYPE_BONAFIDE,
            ]);

        $certificate = Certificate::query()->where('student_id', $student->id)->firstOrFail();

        $this->actingAs($office)
            ->post(route('certificates.cancel', $certificate), ['cancel_reason' => 'Issued in error'])
            ->assertRedirect();

        $certificate->refresh();
        $this->assertSame(Certificate::STATUS_CANCELLED, $certificate->status);

        $this->get(route('certificates.verify', $certificate->verify_token))
            ->assertOk()
            ->assertSee('Cancelled', false);
    }

    public function test_teacher_without_issue_permission_forbidden_on_create(): void
    {
        $teacher = User::factory()->role('teacher')->create();

        $this->actingAs($teacher)
            ->get(route('certificates.create'))
            ->assertForbidden();
    }
}
