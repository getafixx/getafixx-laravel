<?php

namespace Tests\Feature;

use App\Enums\TitleType;
use App\Enums\WatchStatus;
use App\Models\Setting;
use App\Models\Title;
use App\Services\Trakt;
use App\Services\TraktSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TraktSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.trakt.client_id' => 'cid', 'services.trakt.client_secret' => 'secret', 'services.tmdb.key' => null]);
        Setting::put(Trakt::TOKEN_KEY, ['access_token' => 'tok', 'refresh_token' => 'ref', 'expires_at' => now()->addDay()->toIso8601String()]);
    }

    private function fakeTrakt(array $history, ?array $watching = null): void
    {
        Http::fake([
            'api.trakt.tv/sync/history*' => Http::response($history, 200, ['X-Pagination-Page-Count' => '1']),
            'api.trakt.tv/users/me/watching' => $watching ? Http::response($watching) : Http::response(null, 204),
        ]);
    }

    public function test_it_creates_titles_from_history_and_sets_status_and_progress(): void
    {
        $this->fakeTrakt([
            ['watched_at' => '2026-12-20T20:00:00Z', 'type' => 'movie', 'movie' => ['title' => 'Heat', 'year' => 1995, 'ids' => ['trakt' => 1, 'tmdb' => 949]]],
            ['watched_at' => '2026-12-30T20:00:00Z', 'type' => 'episode', 'episode' => ['season' => 2, 'number' => 3], 'show' => ['title' => 'Severance', 'year' => 2022, 'ids' => ['trakt' => 5, 'tmdb' => 95396]]],
            ['watched_at' => '2026-12-29T20:00:00Z', 'type' => 'episode', 'episode' => ['season' => 2, 'number' => 2], 'show' => ['title' => 'Severance', 'year' => 2022, 'ids' => ['trakt' => 5, 'tmdb' => 95396]]],
        ]);

        $stats = app(TraktSync::class)->run();

        $film = Title::where('tmdb_id', 949)->sole();
        $this->assertSame(WatchStatus::Watched, $film->status);
        $this->assertSame('2026-12-20', $film->watched_on->toDateString());

        $show = Title::where('type', TitleType::Series)->sole();
        $this->assertSame(WatchStatus::Watching, $show->status);
        $this->assertSame('S2 E3', $show->progress());
        $this->assertSame(2, $stats['created']);
        $this->assertNotNull(Setting::get(TraktSync::LAST_SYNC_KEY));

        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer tok') && $r->hasHeader('trakt-api-key', 'cid'));
    }

    public function test_manual_edits_win(): void
    {
        $dropped = Title::factory()->series()->create(['tmdb_id' => 10, 'status' => WatchStatus::Dropped, 'current_season' => 1, 'current_episode' => 1]);
        $rated = Title::factory()->create(['tmdb_id' => 11, 'status' => WatchStatus::Watched, 'rating' => 6, 'favourite_rank' => 1, 'watched_on' => '2026-01-01']);

        $this->fakeTrakt([
            ['watched_at' => '2026-12-30T20:00:00Z', 'type' => 'episode', 'episode' => ['season' => 3, 'number' => 1], 'show' => ['title' => 'X', 'ids' => ['tmdb' => 10]]],
            ['watched_at' => '2026-12-30T20:00:00Z', 'type' => 'movie', 'movie' => ['title' => 'Y', 'ids' => ['tmdb' => 11]]],
        ]);

        app(TraktSync::class)->run();

        $this->assertSame(WatchStatus::Dropped, $dropped->fresh()->status);
        $this->assertSame(1, $dropped->fresh()->current_season);
        $this->assertSame(6, $rated->fresh()->rating);
        $this->assertSame(1, $rated->fresh()->favourite_rank);
        $this->assertSame('2026-12-30', $rated->fresh()->watched_on->toDateString());
    }

    public function test_a_finished_series_with_a_new_episode_is_watching_again(): void
    {
        $show = Title::factory()->series()->create(['tmdb_id' => 20, 'status' => WatchStatus::Watched, 'current_season' => 1, 'current_episode' => 8]);

        $this->fakeTrakt([], ['type' => 'episode', 'episode' => ['season' => 2, 'number' => 1], 'show' => ['title' => 'Z', 'ids' => ['tmdb' => 20]]]);

        app(TraktSync::class)->run();

        $this->assertSame(WatchStatus::Watching, $show->fresh()->status);
        $this->assertSame('S2 E1', $show->fresh()->progress());
    }

    public function test_an_expired_token_is_refreshed(): void
    {
        Setting::put(Trakt::TOKEN_KEY, ['access_token' => 'old', 'refresh_token' => 'ref', 'expires_at' => now()->subMinute()->toIso8601String()]);

        Http::fake([
            'api.trakt.tv/oauth/token' => Http::response(['access_token' => 'new', 'refresh_token' => 'ref2', 'expires_in' => 86400]),
            'api.trakt.tv/sync/history*' => Http::response([], 200),
            'api.trakt.tv/users/me/watching' => Http::response(null, 204),
        ]);

        app(TraktSync::class)->run();

        $this->assertSame('new', Setting::get(Trakt::TOKEN_KEY)['access_token']);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'sync/history') && $r->hasHeader('Authorization', 'Bearer new'));
    }

    public function test_the_command_does_nothing_when_not_connected(): void
    {
        Setting::forget(Trakt::TOKEN_KEY);

        $this->artisan('trakt:sync')->expectsOutputToContain('not connected')->assertSuccessful();
    }

    public function test_the_device_login_stores_the_token(): void
    {
        Setting::forget(Trakt::TOKEN_KEY);
        Http::fake([
            'api.trakt.tv/oauth/device/token' => Http::sequence()
                ->push(null, 400)
                ->push(['access_token' => 'a', 'refresh_token' => 'r', 'expires_in' => 100]),
        ]);

        $trakt = app(Trakt::class);
        $this->assertNull($trakt->pollDeviceLogin('dev'));
        $this->assertNotNull($trakt->pollDeviceLogin('dev'));
        $this->assertTrue($trakt->connected());
    }

    public function test_tokens_are_stored_encrypted(): void
    {
        $raw = Setting::find(Trakt::TOKEN_KEY)->getRawOriginal('value');

        $this->assertStringNotContainsString('tok', $raw);
    }
}
