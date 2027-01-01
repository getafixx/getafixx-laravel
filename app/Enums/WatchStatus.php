<?php

namespace App\Enums;

enum WatchStatus: string
{
    case Watching = 'watching';
    case Watched = 'watched';
    case Want = 'want';
    case Dropped = 'dropped';

    public function label(): string
    {
        return match ($this) {
            self::Watching => 'Watching now',
            self::Watched => 'Watched',
            self::Want => 'Want to watch',
            self::Dropped => 'Dropped',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
