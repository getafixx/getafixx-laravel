<?php

namespace App\Http\Controllers\Webhooks;

use App\Http\Controllers\Controller;
use App\Models\Track;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Receives one row per track from the "New Track I Like" Zapier automation
 * (the same Zap that posts the track to Instagram) via a Webhooks by Zapier
 * "POST" action, and stores it so it shows up on the getafixx.com tracklist.
 */
class SoundcloudTrackWebhookController extends Controller
{
    public function store(Request $request)
    {
        // A shared secret keeps this endpoint from being spammed by anyone
        // who finds the URL. Set WEBHOOK_SECRET in .env and configure the
        // same value as a header in the Zapier webhook action.
        // With no secret configured, nothing gets in (otherwise a missing header would match a missing secret).
        $secret = (string) config('services.soundcloud_webhook.secret');

        if ($secret === '' || ! hash_equals($secret, (string) $request->header('X-Webhook-Secret'))) {
            abort(Response::HTTP_UNAUTHORIZED, 'Invalid webhook secret.');
        }

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'artwork_url' => ['required', 'url', 'max:2048'],
            'track_url' => ['required', 'url', 'max:2048'],
            'posted_at' => ['nullable', 'date'],
        ]);

        // Zapier may retry; the same track URL updates the existing like instead of adding it twice.
        $track = Track::where('source', Track::SOURCE_LIKE)->where('track_url', $validated['track_url'])->first() ?? new Track;
        $track->fill([
            ...$validated,
            'source' => Track::SOURCE_LIKE,
            'posted_at' => $validated['posted_at'] ?? $track->posted_at ?? now(),
        ])->save();

        return response()->json(['id' => $track->id], $track->wasRecentlyCreated ? Response::HTTP_CREATED : Response::HTTP_OK);
    }
}
