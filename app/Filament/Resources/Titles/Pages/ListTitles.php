<?php

namespace App\Filament\Resources\Titles\Pages;

use App\Enums\TitleType;
use App\Enums\WatchStatus;
use App\Filament\Resources\Titles\TitleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListTitles extends ListRecords
{
    protected static string $resource = TitleResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Add a film or series')];
    }

    /** "Top films" and "Top series" list the favourites in order and can be dragged to reorder (GFX-005). */
    public function getTabs(): array
    {
        return [
            'all' => Tab::make('All'),
            'watching' => Tab::make('Watching now')
                ->query(fn (Builder $query) => $query->where('status', WatchStatus::Watching)),
            'films' => Tab::make('Films')
                ->query(fn (Builder $query) => $query->where('type', TitleType::Film)),
            'series' => Tab::make('Series')
                ->query(fn (Builder $query) => $query->where('type', TitleType::Series)),
            'top-films' => Tab::make('Top films')
                ->query(fn (Builder $query) => $query->where('type', TitleType::Film)->whereNotNull('favourite_rank')),
            'top-series' => Tab::make('Top series')
                ->query(fn (Builder $query) => $query->where('type', TitleType::Series)->whereNotNull('favourite_rank')),
        ];
    }

    public function isFavouritesTab(): bool
    {
        return in_array($this->activeTab, ['top-films', 'top-series'], true);
    }
}
