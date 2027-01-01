<?php

namespace App\Http\Controllers;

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
            'tracks' => Track::query()->orderByDesc('posted_at')->orderByDesc('id')->limit(10)->get(),
        ]);
    }

    /** @return list<array{view: string, data: array<string, mixed>}> */
    private function sections(): array
    {
        return [];
    }
}
