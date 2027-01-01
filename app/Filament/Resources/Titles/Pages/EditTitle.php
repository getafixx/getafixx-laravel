<?php

namespace App\Filament\Resources\Titles\Pages;

use App\Filament\Resources\Titles\TitleResource;
use App\Services\TitleImporter;
use App\Services\Tmdb;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use Throwable;

class EditTitle extends EditRecord
{
    protected static string $resource = TitleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('view')
                ->label('View on site')
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->color('gray')
                ->url(fn (): ?string => $this->record->publicUrl())
                ->openUrlInNewTab()
                ->visible(fn (): bool => $this->record->publicUrl() !== null),
            Action::make('refresh')
                ->label('Refresh from TMDB')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->visible(fn (): bool => $this->record->tmdb_id && app(Tmdb::class)->configured())
                ->action(function (): void {
                    try {
                        app(TitleImporter::class)->import($this->record->type, $this->record->tmdb_id);
                        $this->refreshFormData(['title', 'year', 'overview']);
                        Notification::make()->title('Refreshed from TMDB')->success()->send();
                    } catch (Throwable $e) {
                        report($e);
                        Notification::make()->title('TMDB did not answer')->body($e->getMessage())->danger()->send();
                    }
                }),
            DeleteAction::make(),
        ];
    }
}
