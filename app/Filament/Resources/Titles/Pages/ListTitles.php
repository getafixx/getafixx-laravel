<?php

namespace App\Filament\Resources\Titles\Pages;

use App\Enums\TitleType;
use App\Enums\WatchStatus;
use App\Filament\Resources\Titles\TitleResource;
use App\Services\Trakt;
use App\Services\TraktSync;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Throwable;

class ListTitles extends ListRecords
{
    protected static string $resource = TitleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('traktSync')
                ->label('Sync from Trakt')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (): bool => app(Trakt::class)->connected())
                ->action(function (): void {
                    try {
                        $stats = app(TraktSync::class)->run();
                        Notification::make()
                            ->title('Synced from Trakt')
                            ->body("{$stats['created']} new, {$stats['updated']} updated")
                            ->success()
                            ->send();
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()->title('Trakt sync failed')->body($e->getMessage())->danger()->send();
                    }
                }),
            CreateAction::make()->label('Add a film or series'),
        ];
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
