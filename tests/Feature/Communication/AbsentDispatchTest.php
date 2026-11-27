<?php

namespace Tests\Feature\Communication;

use App\Models\AcademicSession;
use App\Models\Guardian;
use App\Models\MessageDispatch;
use App\Models\Section;
use App\Models\Student;
use App\Models\TeacherAllocation;
use App\Models\User;
use App\Services\Communication\NotificationTemplateService;
use App\Services\SettingsService;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Tests\TestCase;

class AbsentDispatchTest extends TestCase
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

        app(NotificationTemplateService::class)->ensureDefaults();
    }

    public function test_absent_marking_notifies_guardian_and_sends_sms_when_enabled(): void
    {
        /** @var SettingsService $settings */
        $settings = app(SettingsService::class);
        $settings->set('sms', 'enabled', true);

        $sessionId = AcademicSession::query()->current()->value('id');
        $section = Section::query()->where('academic_session_id', $sessionId)->firstOrFail();

        $parent = User::factory()->role('parent')->create(['phone' => '9876543210']);
        $guardian = Guardian::factory()->create([
            'user_id' => $parent->id,
            'mobile' => '9876543210',
        ]);

        $student = Student::factory()->create([
            'academic_session_id' => $sessionId,
            'school_class_id' => $section->school_class_id,
            'section_id' => $section->id,
        ]);
        $student->guardians()->attach($guardian->id, ['is_primary' => true]);

        $principal = User::factory()->role('principal')->create();

        $date = now()->toDateString();

        $this->actingAs($principal)
            ->post(route('attendance.store'), [
                'section_id' => $section->id,
                'date' => $date,
                'rows' => [
                    ['student_id' => $student->id, 'status' => 'absent'],
                ],
            ])
            ->assertRedirect(route('attendance.index'));

        $this->assertTrue(
            DatabaseNotification::query()
                ->where('notifiable_id', $parent->id)
                ->where('type', 'App\\Notifications\\StudentAbsentNotification')
                ->exists()
        );

        $this->assertDatabaseHas('message_dispatches', [
            'event_key' => 'student.absent',
            'channel' => MessageDispatch::CHANNEL_SMS,
            'status' => MessageDispatch::STATUS_SENT,
            'recipient_address' => '9876543210',
        ]);
    }

    public function test_sms_dispatch_not_created_when_sms_disabled(): void
    {
        $sessionId = AcademicSession::query()->current()->value('id');
        $section = Section::query()->where('academic_session_id', $sessionId)->firstOrFail();

        $parent = User::factory()->role('parent')->create();
        $guardian = Guardian::factory()->create(['user_id' => $parent->id, 'mobile' => '9000000001']);

        $student = Student::factory()->create([
            'academic_session_id' => $sessionId,
            'school_class_id' => $section->school_class_id,
            'section_id' => $section->id,
        ]);
        $student->guardians()->attach($guardian->id);

        $teacher = User::factory()->role('teacher')->create();
        TeacherAllocation::query()->create([
            'user_id' => $teacher->id,
            'academic_session_id' => $sessionId,
            'school_class_id' => $section->school_class_id,
            'section_id' => $section->id,
            'is_class_teacher' => true,
            'is_active' => true,
        ]);

        $this->actingAs($teacher)
            ->post(route('attendance.store'), [
                'section_id' => $section->id,
                'date' => now()->toDateString(),
                'rows' => [
                    ['student_id' => $student->id, 'status' => 'absent'],
                ],
            ]);

        $this->assertDatabaseMissing('message_dispatches', [
            'channel' => MessageDispatch::CHANNEL_SMS,
        ]);

        $this->assertTrue(
            DatabaseNotification::query()
                ->where('notifiable_id', $parent->id)
                ->exists()
        );
    }
}
