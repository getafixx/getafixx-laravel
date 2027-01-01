<?php

namespace Tests\Feature\Admin;

use App\Enums\TitleType;
use App\Enums\WatchStatus;
use App\Filament\Resources\Titles\Pages\CreateTitle;
use App\Filament\Resources\Titles\Pages\EditTitle;
use App\Filament\Resources\Titles\Pages\ListTitles;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class TitleAdminTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create());
        Storage::fake('public');
    }

    public function test_the_list_and_its_tabs_load(): void
    {
        $film = Title::factory()->create(['title' => 'Heat', 'status' => WatchStatus::Watching]);

        foreach (['all', 'watching', 'films', 'series', 'top-films', 'top-series'] as $tab) {
            Livewire::test(ListTitles::class)->set('activeTab', $tab)->assertOk();
        }

        Livewire::test(ListTitles::class)->set('activeTab', 'watching')->assertCanSeeTableRecords([$film]);
    }

    public function test_adding_from_tmdb_imports_details_and_keeps_my_fields(): void
    {
        config(['services.tmdb.key' => 'k']);
        Http::fake([
            'api.themoviedb.org/3/movie/949*' => Http::response([
                'id' => 949, 'title' => 'Heat', 'release_date' => '1995-12-15', 'overview' => 'Cops and robbers.',
                'genres' => [['name' => 'Crime']], 'runtime' => 170, 'poster_path' => null, 'backdrop_path' => null,
            ]),
        ]);

        Livewire::test(CreateTitle::class)
            ->fillForm(['type' => 'film', 'tmdb_id' => 949, 'status' => 'watched', 'rating' => 9, 'review' => 'Diner scene.'])
            ->call('create')
            ->assertHasNoFormErrors();

        $title = Title::sole();
        $this->assertSame('Heat', $title->title);
        $this->assertSame(170, $title->runtime);
        $this->assertSame(WatchStatus::Watched, $title->status);
        $this->assertSame('★★★★½', $title->stars());
    }

    public function test_adding_by_hand_without_a_tmdb_key(): void
    {
        config(['services.tmdb.key' => null]);

        Livewire::test(CreateTitle::class)
            ->fillForm(['type' => 'series', 'title' => 'Some Show', 'year' => 2020, 'status' => 'watching', 'current_season' => 2])
            ->call('create')
            ->assertHasNoFormErrors();

        $title = Title::sole();
        $this->assertSame(TitleType::Series, $title->type);
        $this->assertSame('S2', $title->progress());
    }

    public function test_the_same_tmdb_title_cannot_be_added_twice(): void
    {
        config(['services.tmdb.key' => 'k']);
        Title::factory()->create(['tmdb_id' => 949]);

        Livewire::test(CreateTitle::class)
            ->fillForm(['type' => 'film', 'tmdb_id' => 949])
            ->call('create')
            ->assertHasFormErrors(['tmdb_id']);
    }

    public function test_editing_my_take(): void
    {
        $title = Title::factory()->create();

        Livewire::test(EditTitle::class, ['record' => $title->getRouteKey()])
            ->fillForm(['status' => 'dropped', 'rating' => 3])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(WatchStatus::Dropped, $title->fresh()->status);
    }
}
