<?php

namespace App\Services;

use App\Models\Track;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use SimpleXMLElement;

/**
 * Imports the owner's own SoundCloud uploads from their public RSS feed (GFX-009). The feed only lists
 * uploads, not likes; likes still come from the Zapier webhook. Follows the feed's "next" pages on the
 * first run, then stops at the first page once it reaches uploads it already has.
 */
class SoundcloudFeed
{
    public function configured(): bool
    {
        return filled(config('services.soundcloud.rss_url'));
    }

    /** @return array{created: int, updated: int} */
    public function import(int $maxPages = 20): array
    {
        $url = config('services.soundcloud.rss_url');
        $stats = ['created' => 0, 'updated' => 0];

        for ($page = 0; $url && $page < $maxPages; $page++) {
            $xml = $this->fetch($url);
            $seenKnown = false;

            foreach ($xml->channel->item as $item) {
                $track = $this->save($item);
                $track->wasRecentlyCreated ? $stats['created']++ : $seenKnown = true;

                if (! $track->wasRecentlyCreated && $track->wasChanged()) {
                    $stats['updated']++;
                }
            }

            // Once a page has uploads we already know, older pages are known too.
            $url = $seenKnown ? null : $this->nextPage($xml);
        }

        return $stats;
    }

    private function save(SimpleXMLElement $item): Track
    {
        $itunes = $item->children('http://www.itunes.com/dtds/podcast-1.0.dtd');
        $guid = trim((string) $item->guid);
        $id = preg_match('~tracks/(\d+)~', $guid, $m) ? 'track:'.$m[1] : $guid;

        $track = Track::firstOrNew(['soundcloud_id' => $id]);
        $track->fill([
            'source' => Track::SOURCE_UPLOAD,
            'title' => trim((string) $item->title),
            'track_url' => trim((string) $item->link),
            'artwork_url' => (string) ($itunes->image?->attributes()['href'] ?? '') ?: $track->artwork_url,
            'description' => trim((string) $itunes->summary) ?: null,
            'duration_seconds' => self::seconds((string) $itunes->duration),
            'posted_at' => CarbonImmutable::parse((string) $item->pubDate),
        ]);
        $track->save();

        return $track;
    }

    private function fetch(string $url): SimpleXMLElement
    {
        $body = Http::timeout(20)->retry(2, 1000)->get($url)->throw()->body();
        $xml = simplexml_load_string($body, options: LIBXML_NONET | LIBXML_NOCDATA);

        if ($xml === false || ! isset($xml->channel)) {
            throw new RuntimeException('The SoundCloud feed is not valid RSS.');
        }

        return $xml;
    }

    private function nextPage(SimpleXMLElement $xml): ?string
    {
        foreach ($xml->channel->children('http://www.w3.org/2005/Atom')->link as $link) {
            if ((string) $link->attributes()['rel'] === 'next') {
                return (string) $link->attributes()['href'];
            }
        }

        return null;
    }

    private static function seconds(string $duration): ?int
    {
        $parts = array_map('intval', array_filter(explode(':', trim($duration)), 'strlen'));

        if (! $parts) {
            return null;
        }

        return array_reduce($parts, fn (int $carry, int $part) => $carry * 60 + $part, 0);
    }
}
