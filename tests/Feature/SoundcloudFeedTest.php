<?php

namespace Tests\Feature;

use App\Models\Track;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SoundcloudFeedTest extends TestCase
{
    use RefreshDatabase;

    private string $feed = 'https://feeds.soundcloud.com/users/soundcloud:users:1/sounds.rss';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.soundcloud.rss_url' => $this->feed]);
    }

    public function test_it_imports_uploads_once(): void
    {
        $rss = file_get_contents(base_path('tests/Fixtures/soundcloud/sounds.rss'));
        // The fixture's "next" page link: answer it with an empty channel.
        Http::fake([
            'feeds.soundcloud.com/*before=*' => Http::response('<?xml version="1.0"?><rss version="2.0"><channel></channel></rss>'),
            'feeds.soundcloud.com/*' => Http::response($rss),
        ]);

        $this->artisan('soundcloud:import-uploads')->expectsOutputToContain('2 new')->assertSuccessful();
        $this->artisan('soundcloud:import-uploads')->expectsOutputToContain('0 new')->assertSuccessful();

        $this->assertSame(2, Track::count());
        $mix = Track::where('soundcloud_id', 'track:2417557749')->sole();
        $this->assertSame(Track::SOURCE_UPLOAD, $mix->source);
        $this->assertSame('Radio Waters MumsAid BigGive Opener', $mix->title);
        $this->assertSame('1:59:35', $mix->duration());
        $this->assertStringContainsString('Little Simz - Gorilla', $mix->description);
        $this->assertStringStartsWith('https://i1.sndcdn.com/artworks-', $mix->artwork_url);
    }

    public function test_it_does_nothing_without_a_feed(): void
    {
        config(['services.soundcloud.rss_url' => null]);

        $this->artisan('soundcloud:import-uploads')->expectsOutputToContain('not set')->assertSuccessful();
    }
}
