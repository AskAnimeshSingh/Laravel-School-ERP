<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\Section;
use App\Models\TeacherAllocation;
use App\Models\User;
use App\Services\SettingsService;
use Illuminate\Database\Seeder;

class AttendanceDemoSeeder extends Seeder
{
    public function run(): void
    {
        app(SettingsService::class)->set('academic', 'attendance_edit_window_hours', 6);

        $sessionId = AcademicSession::query()->current()->value('id');
        $teacher = User::query()->where('email', 'teacher@school.test')->first();
        $section = Section::query()->where('academic_session_id', $sessionId)->orderBy('id')->first();

        if ($teacher && $section) {
            TeacherAllocation::query()->updateOrCreate(
                [
                    'user_id' => $teacher->id,
                    'academic_session_id' => $sessionId,
                    'section_id' => $section->id,
                ],
                [
                    'school_class_id' => $section->school_class_id,
                    'is_class_teacher' => true,
                    'is_active' => true,
                ],
            );
        }
    }
}
