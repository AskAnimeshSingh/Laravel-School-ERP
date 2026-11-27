<?php

namespace Database\Factories;

use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Staff>
 */
class StaffFactory extends Factory
{
    protected $model = Staff::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'employee_code' => 'EMP/'.now()->format('Y').'/'.str_pad((string) fake()->unique()->numberBetween(1, 99999), 5, '0', STR_PAD_LEFT),
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'gender' => fake()->randomElement(['male', 'female']),
            'phone' => fake()->numerify('98########'),
            'email' => fake()->unique()->safeEmail(),
            'designation' => 'Teacher',
            'department' => 'Academic',
            'employment_type' => 'permanent',
            'status' => Staff::STATUS_DRAFT,
            'created_by' => User::factory(),
        ];
    }

    public function appointed(): static
    {
        return $this->state(fn (): array => [
            'status' => Staff::STATUS_APPOINTED,
            'appointed_at' => now(),
        ]);
    }
}
