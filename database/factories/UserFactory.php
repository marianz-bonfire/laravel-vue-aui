<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    public function definition(): array
    {
        $gender = fake()->randomElement(['Male', 'Female']);
        $first = fake()->firstName(strtolower($gender));
        $last = fake()->lastName();

        return [
            'username' => Str::lower(Str::slug($first.'.'.$last, '.')).fake()->unique()->numberBetween(1, 9999),
            'first_name' => $first,
            'last_name' => $last,
            'email' => fake()->unique()->safeEmail(),
            'gender' => $gender,
            'country' => fake()->country(),
            'address' => fake()->streetAddress(),
            'status' => fake()->boolean(80),
            'last_accessed_at' => fake()->optional(0.9)->dateTimeBetween('-90 days'),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => ['status' => false]);
    }
}
