<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Titles\Pages\ListTitles;
use App\Models\Title;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FavouritesTest extends TestCase
{
    use RefreshDatabase;

    public function test_favourites_are_numbered_per_type_and_close_gaps(): void
    {
        [$a, $b, $c] = Title::factory()->count(3)->create();
        $show = Title::factory()->series()->create();

        foreach ([$a, $b, $c, $show] as $t) {
            $t->addToFavourites();
        }

        $this->assertSame([1, 2, 3], [$a->fresh()->favourite_rank, $b->fresh()->favourite_rank, $c->fresh()->favourite_rank]);
        $this->assertSame(1, $show->fresh()->favourite_rank);

        $a->fresh()->removeFromFavourites();

        $this->assertNull($a->fresh()->favourite_rank);
        $this->assertSame([1, 2], [$b->fresh()->favourite_rank, $c->fresh()->favourite_rank]);
        $this->assertSame(1, $show->fresh()->favourite_rank);
    }

    public function test_the_favourite_action_and_reordering_in_the_admin(): void
    {
        $this->actingAs(User::factory()->create());
        [$a, $b] = Title::factory()->count(2)->create();

        Livewire::test(ListTitles::class)
            ->callTableAction('favourite', $a)
            ->callTableAction('favourite', $b);

        $this->assertSame(2, $b->fresh()->favourite_rank);

        Livewire::test(ListTitles::class)
            ->set('activeTab', 'top-films')
            ->assertCanSeeTableRecords([$a, $b], inOrder: true)
            ->call('reorderTable', [(string) $b->id, (string) $a->id]);

        $this->assertSame(1, $b->fresh()->favourite_rank);
        $this->assertSame(2, $a->fresh()->favourite_rank);
    }
}
