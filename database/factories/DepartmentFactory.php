<?php

namespace Database\Factories;

use App\Enums\Appearance;
use App\Models\Department;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Department>
 */
class DepartmentFactory extends Factory
{
    public function definition(): array
    {
        $name = fake()->unique()->words(2, true);

        return [
            'code' => Str::upper(Str::substr(Str::slug($name, ''), 0, 4)).fake()->unique()->numberBetween(10, 99),
            'name' => Str::title($name),
            'description' => fake()->sentence(),
            'appearance' => fake()->randomElement(Appearance::cases()),
            'is_active' => true,
        ];
    }
}
