<?php

namespace Database\Seeders;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Subject;
use Illuminate\Database\Seeder;

class AcademicStructureSeeder extends Seeder
{
    public function run(): void
    {
        $session = AcademicSession::query()->current()->first()
            ?? AcademicSession::query()->updateOrCreate(
                ['name' => '2025-26'],
                [
                    'name_hi' => '2025-26',
                    'starts_on' => '2025-04-01',
                    'ends_on' => '2026-03-31',
                    'is_current' => true,
                    'status' => 'active',
                ],
            );

        $classes = [
            ['code' => 'NUR', 'name' => 'Nursery', 'name_hi' => 'नर्सरी', 'sort_order' => 10],
            ['code' => 'LKG', 'name' => 'LKG', 'name_hi' => 'एलकेजी', 'sort_order' => 20],
            ['code' => 'UKG', 'name' => 'UKG', 'name_hi' => 'यूकेजी', 'sort_order' => 30],
            ['code' => 'C1', 'name' => 'Class 1', 'name_hi' => 'कक्षा 1', 'sort_order' => 40],
            ['code' => 'C2', 'name' => 'Class 2', 'name_hi' => 'कक्षा 2', 'sort_order' => 50],
            ['code' => 'C3', 'name' => 'Class 3', 'name_hi' => 'कक्षा 3', 'sort_order' => 60],
            ['code' => 'C4', 'name' => 'Class 4', 'name_hi' => 'कक्षा 4', 'sort_order' => 70],
            ['code' => 'C5', 'name' => 'Class 5', 'name_hi' => 'कक्षा 5', 'sort_order' => 80],
            ['code' => 'C6', 'name' => 'Class 6', 'name_hi' => 'कक्षा 6', 'sort_order' => 90],
            ['code' => 'C7', 'name' => 'Class 7', 'name_hi' => 'कक्षा 7', 'sort_order' => 100],
            ['code' => 'C8', 'name' => 'Class 8', 'name_hi' => 'कक्षा 8', 'sort_order' => 110],
        ];

        foreach ($classes as $row) {
            $class = SchoolClass::query()->updateOrCreate(['code' => $row['code']], $row + ['is_active' => true]);

            Section::query()->updateOrCreate(
                [
                    'academic_session_id' => $session->id,
                    'school_class_id' => $class->id,
                    'name' => 'A',
                ],
                ['is_active' => true, 'capacity' => 40],
            );
        }

        $subjects = [
            ['code' => 'HIN', 'name' => 'Hindi', 'name_hi' => 'हिन्दी'],
            ['code' => 'ENG', 'name' => 'English', 'name_hi' => 'अंग्रेज़ी'],
            ['code' => 'MAT', 'name' => 'Mathematics', 'name_hi' => 'गणित'],
            ['code' => 'EVS', 'name' => 'EVS', 'name_hi' => 'ईवीएस'],
            ['code' => 'SCI', 'name' => 'Science', 'name_hi' => 'विज्ञान'],
            ['code' => 'SST', 'name' => 'Social Studies', 'name_hi' => 'सामाजिक अध्ययन'],
        ];

        $classIds = SchoolClass::query()->pluck('id');

        foreach ($subjects as $subjectRow) {
            $subject = Subject::query()->updateOrCreate(
                ['code' => $subjectRow['code']],
                $subjectRow + ['is_active' => true],
            );
            $subject->schoolClasses()->syncWithoutDetaching($classIds);
        }
    }
}
