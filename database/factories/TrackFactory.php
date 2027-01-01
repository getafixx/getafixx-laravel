<?php

namespace Database\Factories;

use App\Models\Track;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Track>
 */
class TrackFactory extends Factory
{
    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        return [
            'title' => ucfirst(fake()->words(3, true)),
            'artwork_url' => 'https://placehold.co/300x300/1a1d29/e8a33d?text=%E2%99%AA',
            'track_url' => 'https://soundcloud.com/someone/'.fake()->unique()->slug(3),
            'posted_at' => fake()->dateTimeBetween('-3 months', 'now'),
        ];
    }
}
