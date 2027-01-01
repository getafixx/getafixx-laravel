<?php

namespace App\Services;

use App\Enums\TitleType;
use App\Enums\WatchStatus;
use App\Models\Setting;
use App\Models\Title;
use Carbon\CarbonImmutable;
use Throwable;

/**
 * Brings the owner's Trakt history into titles (GFX-007), matched by TMDB id.
 *
 * Manual edits win: Trakt only moves a title forward from no status or "want to watch" (films become
 * watched, series become watching), moves a series' season/episode on when a later episode was watched,
 * and never touches "dropped", ratings, reviews, favourites or the show-on-site switch.
 */
class TraktSync
{
    public const LAST_SYNC_KEY = 'trakt.last_history_at';

    /** @var array{created: int, updated: int, skipped: int} */
    private array $stats = ['created' => 0, 'updated' => 0, 'skipped' => 0];

    public function __construct(private Trakt $trakt, private Tmdb $tmdb, private TitleImporter $importer) {}

    /** @return array{created: int, updated: int, skipped: int} */
    public function run(): array
    {
        $since = Setting::get(self::LAST_SYNC_KEY);
        $startedAt = now();

        $history = $this->trakt->all('/sync/history', array_filter(['start_at' => $since]));

        // Oldest first, so the latest episode is the one left as the series' progress.
        usort($history, fn (array $a, array $b) => strcmp($a['watched_at'] ?? '', $b['watched_at'] ?? ''));

        foreach ($history as $item) {
            match ($item['type'] ?? null) {
                'movie' => $this->film($item['movie'] ?? [], CarbonImmutable::parse($item['watched_at'])),
                'episode' => $this->episode($item['show'] ?? [], $item['episode'] ?? [], CarbonImmutable::parse($item['watched_at'])),
                default => $this->stats['skipped']++,
            };
        }

        $this->nowWatching();

        Setting::put(self::LAST_SYNC_KEY, $startedAt->toIso8601String());

        return $this->stats;
    }

    private function film(array $movie, CarbonImmutable $watchedAt): void
    {
        $title = $this->find(TitleType::Film, $movie);

        if (! $title) {
            return;
        }

        if (in_array($title->status, [null, WatchStatus::Want, WatchStatus::Watching], true)) {
            $title->status = WatchStatus::Watched;
        }

        if ($title->status === WatchStatus::Watched && (! $title->watched_on || $title->watched_on->lt($watchedAt->startOfDay()))) {
            $title->watched_on = $watchedAt->toDateString();
        }

        $this->save($title);
    }

    private function episode(array $show, array $episode, CarbonImmutable $watchedAt): void
    {
        $title = $this->find(TitleType::Series, $show);

        if (! $title || $title->status === WatchStatus::Dropped) {
            return;
        }

        $season = (int) ($episode['season'] ?? 0);
        $number = (int) ($episode['number'] ?? 0);
        $isLater = $season > (int) $title->current_season
            || ($season === (int) $title->current_season && $number > (int) $title->current_episode);

        if (in_array($title->status, [null, WatchStatus::Want], true) || ($title->status === WatchStatus::Watched && $isLater)) {
            $title->status = WatchStatus::Watching;
        }

        if ($isLater && $season > 0) {
            $title->current_season = $season;
            $title->current_episode = $number ?: null;
        }

        $title->started_on ??= $watchedAt->toDateString();

        $this->save($title);
    }

    /** Whatever Trakt says is playing right now is "watching". */
    private function nowWatching(): void
    {
        $now = $this->trakt->get('/users/me/watching');

        if (! $now) {
            return;
        }

        if (($now['type'] ?? null) === 'movie') {
            $title = $this->find(TitleType::Film, $now['movie'] ?? []);

            if ($title && in_array($title->status, [null, WatchStatus::Want], true)) {
                $title->status = WatchStatus::Watching;
                $this->save($title);
            }
        } elseif (($now['type'] ?? null) === 'episode') {
            $this->episode($now['show'] ?? [], $now['episode'] ?? [], CarbonImmutable::now());
        }
    }

    /** The title for a Trakt movie/show, imported from TMDB (or from Trakt's own name when TMDB is not set up). */
    private function find(TitleType $type, array $item): ?Title
    {
        $ids = $item['ids'] ?? [];
        $tmdbId = isset($ids['tmdb']) ? (int) $ids['tmdb'] : null;

        $title = ($tmdbId ? Title::where('type', $type)->where('tmdb_id', $tmdbId)->first() : null)
            ?? (isset($ids['trakt']) ? Title::where('type', $type)->where('trakt_id', $ids['trakt'])->first() : null);

        if (! $title && $tmdbId && $this->tmdb->configured()) {
            try {
                $title = $this->importer->import($type, $tmdbId);
                $this->stats['created']++;
            } catch (Throwable $e) {
                report($e);
            }
        }

        if (! $title && filled($item['title'] ?? null)) {
            $title = Title::create([
                'type' => $type,
                'tmdb_id' => $tmdbId,
                'imdb_id' => $ids['imdb'] ?? null,
                'title' => $item['title'],
                'year' => $item['year'] ?? null,
            ]);
            $this->stats['created']++;
        }

        if (! $title) {
            $this->stats['skipped']++;

            return null;
        }

        $title->trakt_id ??= $ids['trakt'] ?? null;

        return $title;
    }

    private function save(Title $title): void
    {
        if ($title->isDirty()) {
            $title->save();
            $this->stats['updated']++;
        }
    }
}
