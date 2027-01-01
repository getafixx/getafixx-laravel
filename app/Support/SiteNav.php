<?php

namespace App\Support;

use Illuminate\Support\Facades\Route;

/**
 * The public site's main navigation. A link only shows once its route exists, so each section appears as
 * its ticket lands.
 */
class SiteNav
{
    /** @return list<array{label: string, url: string, active: bool}> */
    public static function items(): array
    {
        $links = [
            'Films' => ['films.index', 'films.*'],
            'TV' => ['tv.index', 'tv.*'],
            'Music' => ['music.index', 'music.*'],
            'Blog' => ['blog.index', 'blog.*'],
        ];

        $items = [];

        foreach ($links as $label => [$route, $pattern]) {
            if (Route::has($route)) {
                $items[] = ['label' => $label, 'url' => route($route), 'active' => request()->routeIs($pattern)];
            }
        }

        return $items;
    }
}
