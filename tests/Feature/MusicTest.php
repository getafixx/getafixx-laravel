<?php

namespace Tests\Feature;

use App\Filament\Resources\Tracks\Pages\CreateTrack;
use App\Filament\Resources\Tracks\Pages\ListTracks;
use App\Models\Track;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MusicTest extends TestCase
{
    use RefreshDatabase;

    public function test_music_page_shows_mixes_with_players_and_all_tracks(): void
    {
        Track::factory()->create(['title' => 'My Big Mix', 'source' => 'upload', 'description' => '0:00 Someone - Something', 'track_url' => 'https://soundcloud.com/getafixx/big-mix']);
        Track::factory()->create(['title' => 'A Liked Tune', 'source' => 'like']);
        Track::factory()->create(['title' => 'Hidden Tune', 'is_hidden' => true]);

        $this->get('/music')
            ->assertOk()
            ->assertSee('w.soundcloud.com/player/?url='.urlencode('https://soundcloud.com/getafixx/big-mix'), false)
            ->assertSee('Someone - Something')
            ->assertSee('A Liked Tune')
            ->assertDontSee('Hidden Tune');

        $this->get('/music?source=like')->assertOk()->assertSee('A Liked Tune')->assertDontSee('My Big Mix');
    }

    public function test_pinned_tracks_come_first(): void
    {
        Track::factory()->create(['title' => 'Newest', 'posted_at' => now()]);
        Track::factory()->create(['title' => 'Old But Pinned', 'posted_at' => now()->subYear(), 'is_pinned' => true]);

        $this->get('/')->assertSeeInOrder(['Old But Pinned', 'Newest']);
    }

    public function test_admin_hide_pin_and_add(): void
    {
        $this->actingAs(User::factory()->create());
        $track = Track::factory()->create();

        Livewire::test(ListTracks::class)
            ->callTableAction('hide', $track)
            ->callTableAction('pin', $track);

        $this->assertTrue($track->fresh()->is_hidden);
        $this->assertTrue($track->fresh()->is_pinned);

        Livewire::test(CreateTrack::class)
            ->fillForm(['title' => 'By Hand', 'track_url' => 'https://soundcloud.com/x/y', 'source' => 'like'])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('tracks', ['title' => 'By Hand']);
    }
}
