<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A SoundCloud track: one the owner liked (source "like", from the Zapier webhook) or one of their own
 * uploads (source "upload", from the RSS feed, GFX-009).
 */
class Track extends Model
{
    use HasFactory;

    public const SOURCE_LIKE = 'like';

    public const SOURCE_UPLOAD = 'upload';

    protected $fillable = [
        'title',
        'artwork_url',
        'track_url',
        'posted_at',
        'source',
        'soundcloud_id',
        'description',
        'duration_seconds',
        'is_hidden',
        'is_pinned',
    ];

    protected function casts(): array
    {
        return [
            'posted_at' => 'datetime',
            'is_hidden' => 'boolean',
            'is_pinned' => 'boolean',
        ];
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_hidden', false);
    }

    /** Pinned first, then newest. */
    public function scopeLatestFirst(Builder $query): Builder
    {
        return $query->orderByDesc('is_pinned')->orderByDesc('posted_at')->orderByDesc('id');
    }

    public function isUpload(): bool
    {
        return $this->source === self::SOURCE_UPLOAD;
    }

    /** "1:59:35" or "4:20". */
    public function duration(): ?string
    {
        if (! $this->duration_seconds) {
            return null;
        }

        $h = intdiv($this->duration_seconds, 3600);
        $m = intdiv($this->duration_seconds % 3600, 60);
        $s = $this->duration_seconds % 60;

        return $h ? sprintf('%d:%02d:%02d', $h, $m, $s) : sprintf('%d:%02d', $m, $s);
    }
}
