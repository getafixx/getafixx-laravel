<?php

namespace App\Enums;

enum TitleType: string
{
    case Film = 'film';
    case Series = 'series';

    public function label(): string
    {
        return match ($this) {
            self::Film => 'Film',
            self::Series => 'Series',
        };
    }

    /** TMDB's name for this kind of title in its URLs: /movie/… or /tv/…. */
    public function tmdbPath(): string
    {
        return match ($this) {
            self::Film => 'movie',
            self::Series => 'tv',
        };
    }
}
