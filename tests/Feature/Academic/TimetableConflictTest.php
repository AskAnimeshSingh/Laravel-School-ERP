<?php

namespace Tests\Feature\Academic;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\User;
use App\Services\Academic\TimetableService;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class TimetableConflictTest extends TestCase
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

    public function test_teacher_double_booking_is_rejected(): void
    {
        $sessionId = (int) AcademicSession::query()->current()->value('id');
        $nurSection = (int) Section::query()
            ->whereHas('schoolClass', fn ($q) => $q->where('code', 'NUR'))
            ->value('id');
        $lkgSection = (int) Section::query()
            ->whereHas('schoolClass', fn ($q) => $q->where('code', 'LKG'))
            ->value('id');

        $nurClassId = (int) SchoolClass::query()->where('code', 'NUR')->value('id');
        $lkgClassId = (int) SchoolClass::query()->where('code', 'LKG')->value('id');

        $teacher = User::factory()->role('teacher')->create();
        $timetable = app(TimetableService::class);

        $timetable->upsertSlot([
            'academic_session_id' => $sessionId,
            'school_class_id' => $nurClassId,
            'section_id' => $nurSection,
            'teacher_id' => $teacher->id,
            'day_of_week' => 2,
            'period_number' => 1,
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('This teacher is already assigned');

        $timetable->upsertSlot([
            'academic_session_id' => $sessionId,
            'school_class_id' => $lkgClassId,
            'section_id' => $lkgSection,
            'teacher_id' => $teacher->id,
            'day_of_week' => 2,
            'period_number' => 1,
        ]);
    }
}
