<?php

namespace Database\Factories;

use App\Models\Role;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Role>
 */
class RoleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $code = 'role_'.Str::lower(Str::random(6));

        return [
            'code' => $code,
            'name' => fake()->jobTitle(),
            'name_hi' => null,
            'portal' => 'admin',
            'level' => 100,
            'is_system' => false,
            'is_active' => true,
        ];
    }
}
