<?php

namespace Tests\Feature\Tmdb;

use App\Enums\TitleType;
use App\Models\Title;
use App\Services\TitleImporter;
use App\Services\Tmdb;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TitleImporterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.tmdb.key' => 'abc123']);
        Storage::fake('public');
    }

    public function test_it_imports_a_film_with_its_poster(): void
    {
        Http::fake([
            'api.themoviedb.org/3/movie/603*' => Http::response([
                'id' => 603, 'title' => 'The Matrix', 'original_title' => 'The Matrix', 'release_date' => '1999-03-30',
                'overview' => 'A hacker learns the truth.', 'genres' => [['id' => 1, 'name' => 'Action']],
                'runtime' => 136, 'imdb_id' => 'tt0133093', 'poster_path' => '/p.jpg', 'backdrop_path' => '/b.jpg',
            ]),
            'image.tmdb.org/*' => Http::response('jpegbytes'),
        ]);

        $title = app(TitleImporter::class)->import(TitleType::Film, 603);

        $this->assertSame('The Matrix', $title->title);
        $this->assertSame(1999, $title->year);
        $this->assertSame(['Action'], $title->genres);
        $this->assertSame('the-matrix-1999', $title->slug);
        $this->assertSame('posters/film-603.jpg', $title->poster_file);
        Storage::disk('public')->assertExists('posters/film-603.jpg');
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'api_key=abc123'));
    }

    public function test_it_imports_a_series_and_refreshes_without_duplicating(): void
    {
        Http::fake([
            'api.themoviedb.org/3/tv/1396*' => Http::response([
                'id' => 1396, 'name' => 'Breaking Bad', 'first_air_date' => '2008-01-20', 'overview' => 'Chemistry.',
                'genres' => [['name' => 'Drama']], 'episode_run_time' => [47], 'number_of_seasons' => 5,
                'number_of_episodes' => 62, 'external_ids' => ['imdb_id' => 'tt0903747'], 'poster_path' => null,
                'backdrop_path' => null,
            ]),
        ]);

        $importer = app(TitleImporter::class);
        $importer->import(TitleType::Series, 1396);
        $title = $importer->import(TitleType::Series, 1396);

        $this->assertSame(1, Title::count());
        $this->assertSame(5, $title->number_of_seasons);
        $this->assertSame('tt0903747', $title->imdb_id);
        $this->assertNull($title->posterUrl());
    }

    public function test_search_uses_a_bearer_token_for_a_v4_token(): void
    {
        config(['services.tmdb.key' => 'eyJtoken']);
        Http::fake(['api.themoviedb.org/3/search/movie*' => Http::response(['results' => [
            ['id' => 1, 'title' => 'Alien', 'release_date' => '1979-05-25', 'poster_path' => '/a.jpg'],
        ]])]);

        $results = app(Tmdb::class)->search(TitleType::Film, 'alien');

        $this->assertSame([['tmdb_id' => 1, 'title' => 'Alien', 'year' => 1979, 'overview' => null, 'poster_path' => '/a.jpg']], $results);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer eyJtoken'));
    }
}
