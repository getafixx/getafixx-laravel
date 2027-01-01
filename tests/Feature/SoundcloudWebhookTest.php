<?php

namespace Tests\Feature;

use App\Models\Track;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SoundcloudWebhookTest extends TestCase
{
    use RefreshDatabase;

    private array $payload = [
        'title' => 'A track',
        'artwork_url' => 'https://i1.sndcdn.com/artworks-1.jpg',
        'track_url' => 'https://soundcloud.com/someone/a-track',
    ];

    public function test_it_stores_a_track_with_the_right_secret(): void
    {
        config(['services.soundcloud_webhook.secret' => 'test-secret']);

        $this->postJson('/webhooks/soundcloud-track', $this->payload, ['X-Webhook-Secret' => 'test-secret'])
            ->assertCreated();

        $this->assertSame(1, Track::count());
    }

    public function test_it_refuses_a_wrong_secret(): void
    {
        config(['services.soundcloud_webhook.secret' => 'test-secret']);

        $this->postJson('/webhooks/soundcloud-track', $this->payload, ['X-Webhook-Secret' => 'nope'])
            ->assertUnauthorized();
    }

    public function test_it_refuses_everything_when_no_secret_is_configured(): void
    {
        config(['services.soundcloud_webhook.secret' => null]);

        $this->postJson('/webhooks/soundcloud-track', $this->payload)->assertUnauthorized();
        $this->assertSame(0, Track::count());
    }

    public function test_a_retried_post_does_not_add_the_track_twice(): void
    {
        config(['services.soundcloud_webhook.secret' => 'test-secret']);

        $this->postJson('/webhooks/soundcloud-track', $this->payload, ['X-Webhook-Secret' => 'test-secret'])->assertCreated();
        $this->postJson('/webhooks/soundcloud-track', $this->payload, ['X-Webhook-Secret' => 'test-secret'])->assertOk();

        $this->assertSame(1, Track::count());
        $this->assertSame(Track::SOURCE_LIKE, Track::first()->source);
    }
}
