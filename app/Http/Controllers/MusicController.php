<?php

namespace App\Http\Controllers;

use App\Models\Track;
use Illuminate\Http\Request;

/** /music (GFX-010): the owner's own mixes with SoundCloud players, then every track, likes and uploads. */
class MusicController extends Controller
{
    public function index(Request $request)
    {
        $source = in_array($request->query('source'), [Track::SOURCE_LIKE, Track::SOURCE_UPLOAD], true) ? $request->query('source') : null;

        return view('music.index', [
            'mixes' => $source === Track::SOURCE_LIKE ? collect() : Track::query()->visible()->where('source', Track::SOURCE_UPLOAD)->latestFirst()->limit(3)->get(),
            'source' => $source,
            'tracks' => Track::query()->visible()
                ->when($source, fn ($q) => $q->where('source', $source))
                ->latestFirst()
                ->paginate(30)
                ->withQueryString(),
        ]);
    }
}
