<?php

namespace Tests\Feature;

use App\Enums\WatchStatus;
use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TitlePagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_films_page_shows_favourites_in_order_and_watching_now(): void
    {
        $second = Title::factory()->create(['title' => 'Second Fav', 'favourite_rank' => 2]);
        $first = Title::factory()->create(['title' => 'First Fav', 'favourite_rank' => 1]);
        Title::factory()->create(['title' => 'On Now', 'status' => WatchStatus::Watching]);
        Title::factory()->series()->create(['title' => 'A Series']);
        Title::factory()->create(['title' => 'Hidden One', 'is_public' => false]);

        $this->get('/films')
            ->assertOk()
            ->assertSeeInOrder(['Top films', 'First Fav', 'Second Fav', 'Watching now', 'On Now'])
            ->assertDontSee('A Series')
            ->assertDontSee('Hidden One');
    }

    public function test_tv_page_and_status_filter(): void
    {
        Title::factory()->series()->create(['title' => 'Dropped Show', 'status' => WatchStatus::Dropped]);
        Title::factory()->series()->create(['title' => 'Done Show', 'status' => WatchStatus::Watched]);

        $this->get('/tv?status=dropped')->assertOk()->assertSee('Dropped Show')->assertDontSee('Done Show');
    }

    public function test_a_title_page(): void
    {
        $title = Title::factory()->series()->create([
            'title' => 'Good Show', 'review' => 'Loved <it>', 'rating' => 8, 'status' => WatchStatus::Watching, 'current_season' => 2, 'current_episode' => 4,
        ]);

        $this->get("/tv/{$title->slug}")
            ->assertOk()
            ->assertSee('Good Show')
            ->assertSee('Loved &lt;it&gt;', false)
            ->assertSee('★★★★')
            ->assertSee('S2 E4');

        $this->get("/films/{$title->slug}")->assertNotFound();
    }

    public function test_hidden_titles_have_no_page(): void
    {
        $title = Title::factory()->create(['is_public' => false]);

        $this->get("/films/{$title->slug}")->assertNotFound();
    }

    public function test_homepage_shows_top_films_and_series(): void
    {
        Title::factory()->create(['title' => 'Fav Film', 'favourite_rank' => 1]);
        Title::factory()->series()->create(['title' => 'Fav Series', 'favourite_rank' => 1]);

        $this->get('/')->assertOk()->assertSeeInOrder(['Top films', 'Fav Film', 'Top series', 'Fav Series'])
            ->assertSee('href="'.route('films.index').'"', false);
    }
}
