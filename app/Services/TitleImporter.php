<?php

namespace App\Services;

use App\Enums\TitleType;
use App\Models\Title;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Creates or refreshes a Title from TMDB and keeps a copy of its poster and backdrop on the public disk.
 * The owner's own fields (status, rating, review, favourites) are never touched here.
 */
class TitleImporter
{
    public function __construct(private Tmdb $tmdb) {}

    public function import(TitleType $type, int $tmdbId): Title
    {
        $details = $this->tmdb->details($type, $tmdbId);

        $title = Title::firstOrNew(['type' => $type, 'tmdb_id' => $tmdbId]);
        $title->fill($details);
        $title->tmdb_synced_at = now();

        if ($title->isDirty('tmdb_poster_path') || ! $title->poster_file) {
            $title->poster_file = $this->download($details['tmdb_poster_path'], 'w500', "posters/{$type->value}-{$tmdbId}") ?? $title->poster_file;
        }

        if ($title->isDirty('tmdb_backdrop_path') || ! $title->backdrop_file) {
            $title->backdrop_file = $this->download($details['tmdb_backdrop_path'], 'w1280', "backdrops/{$type->value}-{$tmdbId}") ?? $title->backdrop_file;
        }

        $title->save();

        return $title;
    }

    /** Saves one TMDB image; null when there is none or the download fails (the TMDB URL is used then). */
    private function download(?string $path, string $size, string $name): ?string
    {
        if (! $path) {
            return null;
        }

        try {
            $response = Http::timeout(20)->get($this->tmdb->imageUrl($path, $size));

            if (! $response->successful()) {
                return null;
            }

            $file = $name.'.'.(pathinfo($path, PATHINFO_EXTENSION) ?: 'jpg');
            Storage::disk('public')->put($file, $response->body());

            return $file;
        } catch (Throwable $e) {
            report($e);

            return null;
        }
    }
}
