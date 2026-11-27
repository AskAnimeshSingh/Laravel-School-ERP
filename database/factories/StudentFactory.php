<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\SchoolClass;
use App\Models\Section;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $session = AcademicSession::query()->current()->first();
        $class = SchoolClass::query()->orderBy('sort_order')->first();
        $section = $session && $class
            ? Section::query()->where('academic_session_id', $session->id)->where('school_class_id', $class->id)->first()
            : null;

        return [
            'admission_no' => 'ADMTEST-'.fake()->unique()->numerify('####'),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'date_of_birth' => fake()->dateTimeBetween('-12 years', '-4 years')->format('Y-m-d'),
            'gender' => fake()->randomElement(['male', 'female']),
            'admission_date' => now()->toDateString(),
            'academic_session_id' => $session?->id,
            'school_class_id' => $class?->id,
            'section_id' => $section?->id,
            'status' => 'active',
        ];
    }
}
