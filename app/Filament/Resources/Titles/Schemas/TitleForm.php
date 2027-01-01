<?php

namespace App\Filament\Resources\Titles\Schemas;

use App\Enums\TitleType;
use App\Enums\WatchStatus;
use App\Models\Title;
use App\Services\Tmdb;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Cache;
use Throwable;

class TitleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Which title')
                ->description(fn (): string => app(Tmdb::class)->configured()
                    ? 'Search TMDB and pick one; details and the poster are filled in for you.'
                    : 'TMDB_API_KEY is not set, so enter the title by hand.')
                ->columns(2)
                ->visibleOn('create')
                ->schema([
                    ToggleButtons::make('type')
                        ->options([TitleType::Film->value => 'Film', TitleType::Series->value => 'Series'])
                        ->default(TitleType::Film->value)
                        ->inline()
                        ->required()
                        ->live()
                        ->columnSpanFull(),
                    Select::make('tmdb_id')
                        ->label('Search TMDB')
                        ->visible(fn (): bool => app(Tmdb::class)->configured())
                        ->searchable()
                        ->native(false)
                        ->live()
                        ->getSearchResultsUsing(fn (string $search, Get $get): array => self::search($get('type'), $search))
                        ->getOptionLabelUsing(fn ($value, Get $get): ?string => self::label($get('type'), (int) $value))
                        ->rules([fn (Get $get) => function (string $attribute, $value, $fail) use ($get) {
                            if ($value && Title::where('type', $get('type'))->where('tmdb_id', $value)->exists()) {
                                $fail('That one is already in your list.');
                            }
                        }])
                        ->columnSpanFull(),
                    TextInput::make('title')
                        ->required(fn (Get $get): bool => blank($get('tmdb_id')))
                        ->visible(fn (Get $get): bool => blank($get('tmdb_id')))
                        ->maxLength(255),
                    TextInput::make('year')
                        ->numeric()
                        ->minValue(1880)
                        ->maxValue(2100)
                        ->visible(fn (Get $get): bool => blank($get('tmdb_id'))),
                ]),
            Section::make('Details')
                ->columns(2)
                ->visibleOn('edit')
                ->schema([
                    TextInput::make('title')->required()->maxLength(255),
                    TextInput::make('year')->numeric()->minValue(1880)->maxValue(2100),
                    Textarea::make('overview')->rows(4)->columnSpanFull(),
                ]),
            Section::make('My take')
                ->columns(2)
                ->schema([
                    Select::make('status')
                        ->options(WatchStatus::options())
                        ->native(false)
                        ->placeholder('No status')
                        ->live(),
                    Select::make('rating')
                        ->options(collect(range(10, 1))->mapWithKeys(fn (int $r) => [
                            $r => str_repeat('★', intdiv($r, 2)).($r % 2 ? '½' : '').' ('.($r / 2).')',
                        ])->all())
                        ->native(false)
                        ->placeholder('No rating'),
                    DatePicker::make('started_on')->label('Started'),
                    DatePicker::make('watched_on')->label('Finished / watched'),
                    TextInput::make('current_season')
                        ->label('Current season')
                        ->numeric()
                        ->minValue(1)
                        ->visible(fn (Get $get, ?Title $record): bool => ($record?->type?->value ?? $get('type')) === TitleType::Series->value),
                    TextInput::make('current_episode')
                        ->label('Current episode')
                        ->numeric()
                        ->minValue(1)
                        ->visible(fn (Get $get, ?Title $record): bool => ($record?->type?->value ?? $get('type')) === TitleType::Series->value),
                    Textarea::make('review')
                        ->label('Review / note')
                        ->rows(5)
                        ->columnSpanFull(),
                    Toggle::make('is_public')
                        ->label('Show on the site')
                        ->default(true),
                ]),
        ]);
    }

    /** TMDB search results as Select options, remembering each label so the chosen one shows after a reload. */
    private static function search(?string $type, string $search): array
    {
        $type = TitleType::tryFrom((string) $type) ?? TitleType::Film;

        try {
            $results = app(Tmdb::class)->search($type, $search);
        } catch (Throwable $e) {
            report($e);

            return [];
        }

        return collect($results)->mapWithKeys(function (array $r) use ($type) {
            $label = $r['title'].($r['year'] ? " ({$r['year']})" : '');
            Cache::put(self::labelKey($type->value, $r['tmdb_id']), $label, now()->addHour());

            return [$r['tmdb_id'] => $label];
        })->all();
    }

    /** The chosen option's label: from the last search, else asked from TMDB (which also proves the id exists). */
    private static function label(?string $type, int $id): ?string
    {
        $type = TitleType::tryFrom((string) $type) ?? TitleType::Film;

        return Cache::get(self::labelKey($type->value, $id)) ?? rescue(function () use ($type, $id) {
            $d = app(Tmdb::class)->details($type, $id);

            return $d['title'].($d['year'] ? " ({$d['year']})" : '');
        }, null, report: false);
    }

    private static function labelKey(?string $type, int $id): string
    {
        return "tmdb:label:{$type}:{$id}";
    }
}
