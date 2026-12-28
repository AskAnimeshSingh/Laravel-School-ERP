<?php

namespace Database\Factories;

use App\Models\Student;
use App\Models\StudentLeave;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<StudentLeave> */
class StudentLeaveFactory extends Factory
{
    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'starts_on' => now()->addDay()->toDateString(),
            'ends_on' => now()->addDays(2)->toDateString(),
            'reason' => fake()->sentence(),
            'status' => StudentLeave::PENDING,
            'requested_by' => User::factory(),
        ];
    }
}
