<?php

namespace App\Models;

use App\Enums\TitleType;
use App\Enums\WatchStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * A film or a series. Details come from TMDB (App\Services\TitleImporter); posters are kept on the public
 * disk so the site does not depend on TMDB's image servers.
 */
class Title extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'type' => TitleType::class,
            'genres' => 'array',
            'release_date' => 'date',
            'tmdb_synced_at' => 'datetime',
            'status' => WatchStatus::class,
            'started_on' => 'date',
            'watched_on' => 'date',
            'is_public' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Title $title) {
            if (blank($title->slug)) {
                $title->slug = static::uniqueSlug($title->title.($title->year ? ' '.$title->year : ''), $title->id);
            }
        });
    }

    public static function uniqueSlug(string $text, ?int $ignoreId = null): string
    {
        $base = Str::limit(Str::slug($text), 100, '') ?: 'title';
        $slug = $base;

        for ($i = 2; static::where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = "$base-$i";
        }

        return $slug;
    }

    public function scopeFilms(Builder $query): Builder
    {
        return $query->where('type', TitleType::Film);
    }

    public function scopeSeries(Builder $query): Builder
    {
        return $query->where('type', TitleType::Series);
    }

    public function scopePublic(Builder $query): Builder
    {
        return $query->where('is_public', true);
    }

    public function scopeFavourites(Builder $query): Builder
    {
        return $query->whereNotNull('favourite_rank')->orderBy('favourite_rank');
    }

    public function scopeWithStatus(Builder $query, WatchStatus $status): Builder
    {
        return $query->where('status', $status);
    }

    public function isFavourite(): bool
    {
        return $this->favourite_rank !== null;
    }

    /** Puts the title at the end of its type's favourites list. */
    public function addToFavourites(): void
    {
        if ($this->isFavourite()) {
            return;
        }

        $this->favourite_rank = (int) static::where('type', $this->type)->max('favourite_rank') + 1;
        $this->save();
    }

    /** Takes the title off its favourites list and closes the gap it leaves. */
    public function removeFromFavourites(): void
    {
        if (! $this->isFavourite()) {
            return;
        }

        $rank = $this->favourite_rank;
        $this->favourite_rank = null;
        $this->save();

        static::where('type', $this->type)->where('favourite_rank', '>', $rank)->decrement('favourite_rank');
    }

    /** The rating as stars, e.g. ★★★½ for 7. */
    public function stars(): ?string
    {
        if (! $this->rating) {
            return null;
        }

        return str_repeat('★', intdiv($this->rating, 2)).($this->rating % 2 ? '½' : '');
    }

    /** "S2 E5" for a series being watched. */
    public function progress(): ?string
    {
        if ($this->type !== TitleType::Series || ! $this->current_season) {
            return null;
        }

        return 'S'.$this->current_season.($this->current_episode ? ' E'.$this->current_episode : '');
    }

    public function posterUrl(string $size = 'w342'): ?string
    {
        if ($this->poster_file) {
            return Storage::disk('public')->url($this->poster_file);
        }

        return $this->tmdb_poster_path ? config('services.tmdb.image_base_url')."/{$size}{$this->tmdb_poster_path}" : null;
    }

    public function backdropUrl(string $size = 'w1280'): ?string
    {
        if ($this->backdrop_file) {
            return Storage::disk('public')->url($this->backdrop_file);
        }

        return $this->tmdb_backdrop_path ? config('services.tmdb.image_base_url')."/{$size}{$this->tmdb_backdrop_path}" : null;
    }

    /** The title's page on the public site, once those pages exist (GFX-006). */
    public function publicUrl(): ?string
    {
        $route = $this->type === TitleType::Film ? 'films.show' : 'tv.show';

        return Route::has($route) && $this->is_public ? route($route, $this->slug) : null;
    }

    public function tmdbUrl(): ?string
    {
        return $this->tmdb_id ? "https://www.themoviedb.org/{$this->type->tmdbPath()}/{$this->tmdb_id}" : null;
    }
}
