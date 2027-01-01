<?php

namespace Database\Factories;

use App\Enums\TitleType;
use App\Models\Title;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Title>
 */
class TitleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'type' => TitleType::Film,
            'tmdb_id' => fake()->unique()->numberBetween(1, 999999),
            'title' => ucwords(fake()->words(3, true)),
            'year' => fake()->numberBetween(1970, 2026),
            'overview' => fake()->sentence(20),
            'genres' => ['Drama'],
        ];
    }

    public function series(): static
    {
        return $this->state(['type' => TitleType::Series, 'number_of_seasons' => 3]);
    }
}
