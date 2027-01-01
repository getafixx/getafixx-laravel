<?php

namespace App\Models;

use App\Enums\TitleType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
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

    public function tmdbUrl(): ?string
    {
        return $this->tmdb_id ? "https://www.themoviedb.org/{$this->type->tmdbPath()}/{$this->tmdb_id}" : null;
    }
}
