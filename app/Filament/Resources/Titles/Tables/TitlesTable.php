<?php

namespace App\Filament\Resources\Titles\Tables;

use App\Enums\WatchStatus;
use App\Filament\Resources\Titles\Pages\ListTitles;
use App\Models\Title;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class TitlesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('favourite_rank')
                    ->label('#')
                    ->placeholder('')
                    ->width('3rem')
                    ->sortable(),
                ImageColumn::make('poster')
                    ->label('')
                    ->state(fn (Title $record): ?string => $record->posterUrl('w92'))
                    ->imageHeight(60),
                TextColumn::make('title')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Title $record): string => trim($record->type->label().' '.($record->year ?? ''))),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (?WatchStatus $state): ?string => $state?->label())
                    ->color(fn (?WatchStatus $state): string => match ($state) {
                        WatchStatus::Watching => 'primary',
                        WatchStatus::Watched => 'success',
                        WatchStatus::Dropped => 'danger',
                        default => 'gray',
                    })
                    ->description(fn (Title $record): ?string => $record->progress()),
                TextColumn::make('rating')
                    ->formatStateUsing(fn (Title $record): ?string => $record->stars())
                    ->color('primary')
                    ->sortable(),
                TextColumn::make('watched_on')
                    ->label('Watched')
                    ->date('j M Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')->options(WatchStatus::options()),
            ])
            ->defaultSort(fn ($query, ListTitles $livewire) => $livewire->isFavouritesTab()
                ? $query->orderBy('favourite_rank')
                : $query->orderByDesc('updated_at'))
            ->reorderable('favourite_rank', fn (ListTitles $livewire): bool => $livewire->isFavouritesTab())
            ->recordActions([
                Action::make('favourite')
                    ->label(fn (Title $record): string => $record->isFavourite() ? 'Unfavourite' : 'Favourite')
                    ->icon(fn (Title $record) => $record->isFavourite() ? Heroicon::Star : Heroicon::OutlinedStar)
                    ->color(fn (Title $record): string => $record->isFavourite() ? 'primary' : 'gray')
                    ->action(fn (Title $record) => $record->isFavourite() ? $record->removeFromFavourites() : $record->addToFavourites()),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
