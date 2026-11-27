<?php

namespace Database\Factories;

use App\Models\AcademicSession;
use App\Models\Enquiry;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enquiry>
 */
class EnquiryFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'enquiry_no' => 'ENQ'.now()->format('ymd').'-'.fake()->unique()->numerify('###'),
            'student_name' => fake()->name(),
            'date_of_birth' => fake()->dateTimeBetween('-10 years', '-4 years')->format('Y-m-d'),
            'gender' => fake()->randomElement(['male', 'female']),
            'academic_session_id' => AcademicSession::query()->current()->value('id'),
            'school_class_id' => SchoolClass::query()->orderBy('sort_order')->value('id'),
            'guardian_name' => fake()->name(),
            'guardian_mobile' => fake()->numerify('9#########'),
            'guardian_relation' => 'father',
            'status' => Enquiry::STATUS_NEW,
        ];
    }
}
