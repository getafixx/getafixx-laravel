<?php

namespace Tests\Feature;

use App\Enums\WatchStatus;
use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class LetterboxdImportTest extends TestCase
{
    use RefreshDatabase;

    private string $fixture;

    protected function setUp(): void
    {
        parent::setUp();
        $this->fixture = base_path('tests/Fixtures/letterboxd');
        config(['services.tmdb.key' => null]);
    }

    public function test_it_imports_the_folder_without_tmdb(): void
    {
        $this->artisan('letterboxd:import', ['path' => $this->fixture])->assertSuccessful();

        $heat = Title::where('title', 'Heat')->sole();
        $this->assertSame(WatchStatus::Watched, $heat->status);
        $this->assertSame(9, $heat->rating);
        $this->assertSame('The diner scene, obviously.', $heat->review);
        $this->assertSame('2024-05-01', $heat->watched_on->toDateString());

        $this->assertSame(WatchStatus::Want, Title::where('title', 'Alien')->sole()->status);
        $this->assertSame(2000, Title::where('title', 'Crouching Tiger, Hidden Dragon')->sole()->year);
        $this->assertSame(3, Title::count());
    }

    public function test_it_does_not_overwrite_what_i_entered_and_reads_a_zip(): void
    {
        Title::factory()->create(['title' => 'Heat', 'year' => 1995, 'rating' => 10, 'review' => 'Mine.', 'status' => WatchStatus::Watched]);

        $zip = sys_get_temp_dir().'/letterboxd-test-'.uniqid().'.zip';
        $z = new ZipArchive;
        $z->open($zip, ZipArchive::CREATE);
        foreach (glob($this->fixture.'/*.csv') as $f) {
            $z->addFile($f, basename($f));
        }
        $z->close();

        $this->artisan('letterboxd:import', ['path' => $zip])->assertSuccessful();
        @unlink($zip);

        $heat = Title::where('title', 'Heat')->sole();
        $this->assertSame(10, $heat->rating);
        $this->assertSame('Mine.', $heat->review);
    }

    public function test_it_matches_films_on_tmdb(): void
    {
        config(['services.tmdb.key' => 'k']);
        Storage::fake('public');
        Http::fake([
            'api.themoviedb.org/3/search/movie*' => Http::response(['results' => [['id' => 949, 'title' => 'Heat', 'release_date' => '1995-12-15']]]),
            'api.themoviedb.org/3/movie/949*' => Http::response(['id' => 949, 'title' => 'Heat', 'release_date' => '1995-12-15', 'genres' => [], 'poster_path' => null, 'backdrop_path' => null, 'overview' => '']),
        ]);

        $this->artisan('letterboxd:import', ['path' => $this->fixture])->assertSuccessful();

        $this->assertSame(949, Title::where('title', 'Heat')->sole()->tmdb_id);
    }
}
