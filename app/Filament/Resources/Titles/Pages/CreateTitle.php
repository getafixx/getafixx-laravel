<?php

namespace App\Filament\Resources\Titles\Pages;

use App\Enums\TitleType;
use App\Filament\Resources\Titles\TitleResource;
use App\Models\Title;
use App\Services\TitleImporter;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class CreateTitle extends CreateRecord
{
    protected static string $resource = TitleResource::class;

    /** With a TMDB pick, the details come from TMDB; the owner's own fields are added on top. */
    protected function handleRecordCreation(array $data): Model
    {
        $type = TitleType::from($data['type']);
        $own = Arr::only($data, ['status', 'rating', 'review', 'started_on', 'watched_on', 'current_season', 'current_episode', 'is_public']);

        if (filled($data['tmdb_id'] ?? null)) {
            $title = app(TitleImporter::class)->import($type, (int) $data['tmdb_id']);
            $title->fill($own)->save();

            return $title;
        }

        return Title::create([...$own, 'type' => $type, 'title' => $data['title'], 'year' => $data['year'] ?? null]);
    }
}
