<?php

namespace App\Services;

use App\Enums\TitleType;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * A small TMDB client: search and details for films and series, normalised to the fields a Title keeps.
 * Works with either a v3 API key or a v4 read access token (TMDB_API_KEY).
 */
class Tmdb
{
    public function configured(): bool
    {
        return filled(config('services.tmdb.key'));
    }

    /**
     * @return list<array{tmdb_id: int, title: string, year: ?int, overview: ?string, poster_path: ?string}>
     */
    public function search(TitleType $type, string $query): array
    {
        $query = trim($query);

        if ($query === '') {
            return [];
        }

        return Cache::remember('tmdb:search:'.$type->value.':'.md5(mb_strtolower($query)), now()->addDay(), function () use ($type, $query) {
            $results = $this->get("/search/{$type->tmdbPath()}", ['query' => $query, 'include_adult' => 'false'])['results'] ?? [];

            return collect($results)->take(20)->map(fn (array $r) => [
                'tmdb_id' => (int) $r['id'],
                'title' => $r['title'] ?? $r['name'] ?? '?',
                'year' => self::year($r['release_date'] ?? $r['first_air_date'] ?? null),
                'overview' => $r['overview'] ?? null,
                'poster_path' => $r['poster_path'] ?? null,
            ])->values()->all();
        });
    }

    /**
     * The fields a Title keeps, from TMDB's details of one film or series.
     *
     * @return array<string, mixed>
     */
    public function details(TitleType $type, int $tmdbId): array
    {
        $d = $this->get("/{$type->tmdbPath()}/{$tmdbId}", ['append_to_response' => 'external_ids']);
        $date = $d['release_date'] ?? $d['first_air_date'] ?? null;

        return [
            'type' => $type,
            'tmdb_id' => (int) $d['id'],
            'imdb_id' => $d['imdb_id'] ?? $d['external_ids']['imdb_id'] ?? null,
            'title' => $d['title'] ?? $d['name'],
            'original_title' => $d['original_title'] ?? $d['original_name'] ?? null,
            'year' => self::year($date),
            'release_date' => $date ?: null,
            'overview' => $d['overview'] ?: null,
            'genres' => collect($d['genres'] ?? [])->pluck('name')->all(),
            'runtime' => $d['runtime'] ?? (isset($d['episode_run_time'][0]) ? $d['episode_run_time'][0] : null),
            'number_of_seasons' => $d['number_of_seasons'] ?? null,
            'number_of_episodes' => $d['number_of_episodes'] ?? null,
            'tmdb_poster_path' => $d['poster_path'] ?? null,
            'tmdb_backdrop_path' => $d['backdrop_path'] ?? null,
        ];
    }

    /** The TMDB id of a title found by its IMDb id (used by imports that only know the IMDb id). */
    public function findByImdb(TitleType $type, string $imdbId): ?int
    {
        $found = $this->get("/find/{$imdbId}", ['external_source' => 'imdb_id']);
        $key = $type === TitleType::Film ? 'movie_results' : 'tv_results';

        return isset($found[$key][0]['id']) ? (int) $found[$key][0]['id'] : null;
    }

    public function imageUrl(string $path, string $size = 'w342'): string
    {
        return config('services.tmdb.image_base_url')."/{$size}{$path}";
    }

    private function get(string $path, array $query = []): array
    {
        if (! $this->configured()) {
            throw new RuntimeException('TMDB_API_KEY is not set.');
        }

        return $this->client()->get($path, $query)->throw()->json() ?? [];
    }

    private function client(): PendingRequest
    {
        $key = (string) config('services.tmdb.key');
        $client = Http::baseUrl(config('services.tmdb.base_url'))->acceptJson()->timeout(15)->retry(2, 500, throw: false);

        // A v4 read access token is a JWT; a v3 key is a short hex string sent as a query parameter.
        return str_starts_with($key, 'eyJ')
            ? $client->withToken($key)
            : $client->withQueryParameters(['api_key' => $key]);
    }

    private static function year(?string $date): ?int
    {
        return $date ? (int) substr($date, 0, 4) : null;
    }
}
