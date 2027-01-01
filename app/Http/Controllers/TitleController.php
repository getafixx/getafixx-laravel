<?php

namespace App\Http\Controllers;

use App\Enums\TitleType;
use App\Enums\WatchStatus;
use App\Models\Title;
use Illuminate\Http\Request;

/**
 * Public film and TV pages (GFX-006): /films and /tv list the favourites, what is on now, what was
 * watched lately and everything else; /films/{slug} and /tv/{slug} show one title.
 */
class TitleController extends Controller
{
    public function films(Request $request)
    {
        return $this->index($request, TitleType::Film);
    }

    public function tv(Request $request)
    {
        return $this->index($request, TitleType::Series);
    }

    public function film(string $slug)
    {
        return $this->show(TitleType::Film, $slug);
    }

    public function series(string $slug)
    {
        return $this->show(TitleType::Series, $slug);
    }

    private function index(Request $request, TitleType $type)
    {
        $base = fn () => Title::query()->public()->where('type', $type);
        $status = WatchStatus::tryFrom((string) $request->query('status'));

        return view('titles.index', [
            'type' => $type,
            'favourites' => $base()->favourites()->get(),
            'watching' => $base()->withStatus(WatchStatus::Watching)->latest('updated_at')->get(),
            'recent' => $base()->withStatus(WatchStatus::Watched)->whereNotNull('watched_on')->latest('watched_on')->limit(12)->get(),
            'status' => $status,
            'all' => $base()
                ->when($status, fn ($q) => $q->withStatus($status))
                ->orderBy('title')
                ->paginate(48)
                ->withQueryString(),
        ]);
    }

    private function show(TitleType $type, string $slug)
    {
        $title = Title::query()->public()->where('type', $type)->where('slug', $slug)->firstOrFail();

        return view('titles.show', ['title' => $title]);
    }
}
