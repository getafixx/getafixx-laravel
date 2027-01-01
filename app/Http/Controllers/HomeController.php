<?php

namespace App\Http\Controllers;

use App\Enums\TitleType;
use App\Enums\WatchStatus;
use App\Models\Post;
use App\Models\Title;
use App\Models\Track;

class HomeController extends Controller
{
    /**
     * The homepage: a bit of everything. Each section is a partial with its data; films, TV and blog add
     * theirs as they land.
     */
    public function index()
    {
        return view('home.index', [
            'sections' => $this->sections(),
            'tracks' => Track::query()->visible()->latestFirst()->limit(10)->get(),
        ]);
    }

    /** @return list<array{view: string, data: array<string, mixed>}> */
    private function sections(): array
    {
        $sections = [];
        $watching = Title::query()->public()->withStatus(WatchStatus::Watching)->latest('updated_at')->limit(6)->get();
        $films = Title::query()->public()->where('type', TitleType::Film)->favourites()->limit(5)->get();
        $series = Title::query()->public()->where('type', TitleType::Series)->favourites()->limit(5)->get();

        if ($watching->isNotEmpty()) {
            $sections[] = ['view' => 'home.titles', 'data' => ['heading' => 'Watching now', 'titles' => $watching, 'ranked' => false, 'more' => null]];
        }

        if ($films->isNotEmpty()) {
            $sections[] = ['view' => 'home.titles', 'data' => ['heading' => 'Top films', 'titles' => $films, 'ranked' => true, 'more' => ['films.index', 'All films']]];
        }

        if ($series->isNotEmpty()) {
            $sections[] = ['view' => 'home.titles', 'data' => ['heading' => 'Top series', 'titles' => $series, 'ranked' => true, 'more' => ['tv.index', 'All TV']]];
        }

        $posts = Post::live()->latest('published_at')->limit(3)->get();

        if ($posts->isNotEmpty()) {
            $sections[] = ['view' => 'home.posts', 'data' => ['posts' => $posts]];
        }

        return $sections;
    }
}
