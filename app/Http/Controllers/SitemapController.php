<?php

namespace App\Http\Controllers;

use App\Enums\TitleType;
use App\Models\Post;
use App\Models\Title;

class SitemapController extends Controller
{
    public function __invoke()
    {
        $urls = collect([route('home'), route('films.index'), route('tv.index'), route('music.index'), route('blog.index')])
            ->map(fn (string $loc) => ['loc' => $loc, 'lastmod' => null])
            ->merge(Post::live()->get()->map(fn (Post $p) => ['loc' => $p->url(), 'lastmod' => $p->updated_at]))
            ->merge(Title::query()->public()->get()->map(fn (Title $t) => [
                'loc' => route($t->type === TitleType::Film ? 'films.show' : 'tv.show', $t->slug),
                'lastmod' => $t->updated_at,
            ]));

        return response()->view('sitemap', ['urls' => $urls])->header('Content-Type', 'application/xml; charset=UTF-8');
    }
}
