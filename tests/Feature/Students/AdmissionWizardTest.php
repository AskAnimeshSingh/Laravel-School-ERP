<?php

namespace Tests\Feature\Students;

use App\Models\AcademicSession;
use App\Models\Enquiry;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use App\Models\User;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdmissionWizardTest extends TestCase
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

    /**
     * @return array{user: User, sessionId: int, class: SchoolClass, sectionId: int}
     */
    private function staffContext(): array
    {
        $user = User::factory()->role('principal')->create();
        $class = SchoolClass::query()->where('code', 'NUR')->firstOrFail();
        $sessionId = (int) AcademicSession::query()->current()->value('id');
        $sectionId = (int) Section::query()
            ->where('school_class_id', $class->id)
            ->where('academic_session_id', $sessionId)
            ->value('id');

        return compact('user', 'sessionId', 'class', 'sectionId');
    }

    private function submitWizard(User $user, AcademicSession $session, SchoolClass $class, int $sectionId, array $overrides = []): Enquiry
    {
        $this->actingAs($user)
            ->post(route('enquiries.store'), [
                'source' => 'walk-in',
                'academic_session_id' => $session->id,
                'notes' => 'Family visited campus',
            ])
            ->assertRedirect();

        $enquiry = Enquiry::query()->firstOrFail();

        $base = [
            'first_name' => 'Aarav',
            'last_name' => 'Kumar',
            'date_of_birth' => '2019-05-12',
            'gender' => 'male',
            'blood_group' => 'B+',
            'category' => 'General',
            'previous_school' => 'Little Stars',
        ];

        $this->actingAs($user)
            ->post(route('enquiries.application.step', ['enquiry' => $enquiry, 'step' => 2]), array_merge($base, $overrides))
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('enquiries.application.step', ['enquiry' => $enquiry, 'step' => 3]), [
                'father_name' => 'Ramesh Kumar',
                'father_mobile' => '9876500001',
                'mother_name' => 'Sunita Kumar',
                'mother_mobile' => '9876500002',
                'guardian_name' => 'Ramesh Kumar',
                'guardian_mobile' => '9876543210',
                'guardian_relation' => 'father',
                'emergency_contact_name' => 'Sunita Kumar',
                'emergency_contact_mobile' => '9876500002',
                'emergency_contact_relation' => 'mother',
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('enquiries.application.step', ['enquiry' => $enquiry, 'step' => 4]), [
                'academic_session_id' => $session->id,
                'school_class_id' => $class->id,
                'section_id' => $sectionId,
                'address' => 'Ramnagar Ward 2',
                'village_city' => 'Ramnagar',
                'district' => 'Nainital',
                'state' => 'Uttarakhand',
                'pincode' => '244715',
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('enquiries.application.step', ['enquiry' => $enquiry, 'step' => 5]), [
                'birth_certificate' => UploadedFile::fake()->create('birth.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->post(route('enquiries.application.step', ['enquiry' => $enquiry, 'step' => 6]), [
                'confirm_submit' => '1',
            ])
            ->assertRedirect(route('enquiries.show', $enquiry));

        return $enquiry->fresh();
    }

    public function test_draft_through_steps_to_submit(): void
    {
        ['user' => $user, 'sessionId' => $sessionId, 'class' => $class, 'sectionId' => $sectionId] = $this->staffContext();

        $enquiry = $this->submitWizard($user, AcademicSession::query()->findOrFail($sessionId), $class, $sectionId);

        $this->assertSame(Enquiry::STAGE_APPLICATION_SUBMITTED, $enquiry->workflow_stage);
        $this->assertSame(Enquiry::STATUS_UNDER_REVIEW, $enquiry->status);
        $this->assertNotNull($enquiry->submitted_at);
        $this->assertSame('Aarav Kumar', $enquiry->displayStudentName());
    }

    public function test_office_documents_approve_admit_creates_unique_admission_no(): void
    {
        Notification::fake();
        ['user' => $user, 'sessionId' => $sessionId, 'class' => $class, 'sectionId' => $sectionId] = $this->staffContext();
        $enquiry = $this->submitWizard($user, AcademicSession::query()->findOrFail($sessionId), $class, $sectionId);

        $this->actingAs($user)->post(route('enquiries.office-check', $enquiry))->assertRedirect();
        $this->actingAs($user)->post(route('enquiries.verify-documents', $enquiry->fresh()))->assertRedirect();
        $this->actingAs($user)->post(route('enquiries.principal-review', $enquiry->fresh()))->assertRedirect();
        $this->actingAs($user)->post(route('enquiries.approve', $enquiry->fresh()))->assertRedirect();

        $response = $this->actingAs($user)
            ->post(route('admissions.store', $enquiry->fresh()), [
                'create_parent_login' => 1,
            ]);

        $student = Student::query()->firstOrFail();
        $response->assertRedirect(route('students.show', $student));
        $this->assertStringStartsWith('ADM', $student->admission_no);
        $this->assertSame(Enquiry::STAGE_ADMITTED, $enquiry->fresh()->workflow_stage);
        $this->assertSame('B+', $student->blood_group);
        $this->assertSame('Ramnagar', $student->village_city);
    }

    public function test_reject_keeps_history(): void
    {
        ['user' => $user, 'sessionId' => $sessionId, 'class' => $class, 'sectionId' => $sectionId] = $this->staffContext();
        $enquiry = $this->submitWizard($user, AcademicSession::query()->findOrFail($sessionId), $class, $sectionId);

        $this->actingAs($user)->post(route('enquiries.office-check', $enquiry))->assertRedirect();
        $this->actingAs($user)->post(route('enquiries.verify-documents', $enquiry->fresh()))->assertRedirect();
        $this->actingAs($user)->post(route('enquiries.principal-review', $enquiry->fresh()))->assertRedirect();

        $this->actingAs($user)
            ->post(route('enquiries.reject', $enquiry->fresh()), ['rejection_reason' => 'Age criteria not met'])
            ->assertRedirect();

        $enquiry = $enquiry->fresh();
        $this->assertSame(Enquiry::STAGE_REJECTED, $enquiry->workflow_stage);
        $this->assertSame(Enquiry::STATUS_REJECTED, $enquiry->status);
        $this->assertSame('Age criteria not met', $enquiry->rejection_reason);
        $this->assertNull($enquiry->student_id);
        $this->assertDatabaseHas('enquiries', ['id' => $enquiry->id, 'enquiry_no' => $enquiry->enquiry_no]);
    }

    public function test_waiting_list_works(): void
    {
        ['user' => $user, 'sessionId' => $sessionId, 'class' => $class, 'sectionId' => $sectionId] = $this->staffContext();
        $enquiry = $this->submitWizard($user, AcademicSession::query()->findOrFail($sessionId), $class, $sectionId);

        $this->actingAs($user)->post(route('enquiries.office-check', $enquiry))->assertRedirect();
        $this->actingAs($user)->post(route('enquiries.verify-documents', $enquiry->fresh()))->assertRedirect();
        $this->actingAs($user)->post(route('enquiries.principal-review', $enquiry->fresh()))->assertRedirect();

        $this->actingAs($user)
            ->post(route('enquiries.waiting-list', $enquiry->fresh()), ['decision_notes' => 'Seat full — WL'])
            ->assertRedirect();

        $enquiry = $enquiry->fresh();
        $this->assertSame(Enquiry::STAGE_WAITING_LIST, $enquiry->workflow_stage);
        $this->assertSame(Enquiry::STATUS_WAITING, $enquiry->status);
        $this->assertNotNull($enquiry->waiting_listed_at);
    }
}
