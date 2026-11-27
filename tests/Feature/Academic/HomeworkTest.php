<?php

namespace Tests\Feature\Academic;

use App\Models\AcademicSession;
use App\Models\Homework;
use App\Models\SchoolClass;
use App\Models\User;
use App\Services\Academic\HomeworkService;
use Database\Seeders\AcademicStructureSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomeworkTest extends TestCase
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

    public function test_teacher_can_create_and_publish_homework(): void
    {
        $sessionId = (int) AcademicSession::query()->current()->value('id');
        $classId = (int) SchoolClass::query()->where('code', 'NUR')->value('id');
        $teacher = User::factory()->role('teacher')->create();

        /** @var HomeworkService $homework */
        $homework = app(HomeworkService::class);

        $item = $homework->create([
            'academic_session_id' => $sessionId,
            'school_class_id' => $classId,
            'title' => 'Read chapter 2',
            'due_on' => now()->addWeek()->toDateString(),
        ], $teacher);

        $this->assertSame(Homework::STATUS_DRAFT, $item->status);

        $homework->publish($item);

        $this->assertSame(Homework::STATUS_PUBLISHED, $item->fresh()->status);
        $this->assertNotNull($item->fresh()->published_at);
    }
}
