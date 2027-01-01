<?php

namespace Tests\Feature;

use App\Models\Track;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_shows_the_latest_tracks(): void
    {
        Track::factory()->create(['title' => 'Newest one', 'posted_at' => now()]);
        Track::factory()->create(['title' => 'Older one', 'posted_at' => now()->subWeek()]);

        $this->get('/')->assertOk()->assertSeeInOrder(['Newest one', 'Older one']);
    }

    public function test_it_works_with_nothing_in_it(): void
    {
        $this->get('/')->assertOk()->assertSee('Nothing posted yet');
    }
}
