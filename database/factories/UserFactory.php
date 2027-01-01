<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => 'Max Mustermann',
            'email' => fake()->unique()->safeEmail(),
            'password' => 'password-for-tests',
            'remember_token' => Str::random(10),
        ];
    }
}
