<?php

namespace App\Filament\Resources\Tracks;

use App\Filament\Resources\Tracks\Pages\CreateTrack;
use App\Filament\Resources\Tracks\Pages\EditTrack;
use App\Filament\Resources\Tracks\Pages\ListTracks;
use App\Models\Track;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

/**
 * Music (GFX-010): SoundCloud likes (Zapier) and the owner's uploads (RSS). Hide, pin, edit, or add a track by hand.
 */
class TrackResource extends Resource
{
    protected static ?string $model = Track::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Music';

    protected static ?int $navigationSort = 2;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMusicalNote;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()->columns(2)->schema([
                TextInput::make('title')->required()->maxLength(255)->columnSpanFull(),
                TextInput::make('track_url')->label('SoundCloud URL')->required()->url()->maxLength(2048)->columnSpanFull(),
                TextInput::make('artwork_url')->label('Artwork URL')->url()->maxLength(2048)->columnSpanFull(),
                Select::make('source')
                    ->options([Track::SOURCE_LIKE => 'Liked', Track::SOURCE_UPLOAD => 'My upload'])
                    ->default(Track::SOURCE_LIKE)
                    ->required()
                    ->native(false),
                DateTimePicker::make('posted_at')->label('Date')->default(now()),
                Textarea::make('description')->label('Description / tracklist')->rows(6)->columnSpanFull(),
                Toggle::make('is_pinned')->label('Pin to the top'),
                Toggle::make('is_hidden')->label('Hide from the site'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('artwork_url')->label('')->imageHeight(48),
                TextColumn::make('title')->searchable()->wrap()
                    ->description(fn (Track $record): ?string => $record->duration()),
                TextColumn::make('source')->badge()
                    ->formatStateUsing(fn (string $state): string => $state === Track::SOURCE_UPLOAD ? 'My upload' : 'Liked')
                    ->color(fn (string $state): string => $state === Track::SOURCE_UPLOAD ? 'primary' : 'gray'),
                TextColumn::make('posted_at')->label('Date')->date('j M Y')->sortable(),
                IconColumn::make('is_pinned')->label('Pinned')->boolean(),
                IconColumn::make('is_hidden')->label('Hidden')->boolean(),
            ])
            ->filters([
                SelectFilter::make('source')->options([Track::SOURCE_LIKE => 'Liked', Track::SOURCE_UPLOAD => 'My uploads']),
            ])
            ->defaultSort('posted_at', 'desc')
            ->recordActions([
                Action::make('pin')
                    ->label(fn (Track $record): string => $record->is_pinned ? 'Unpin' : 'Pin')
                    ->icon(Heroicon::OutlinedMapPin)
                    ->color('gray')
                    ->action(fn (Track $record) => $record->update(['is_pinned' => ! $record->is_pinned])),
                Action::make('hide')
                    ->label(fn (Track $record): string => $record->is_hidden ? 'Show' : 'Hide')
                    ->icon(fn (Track $record) => $record->is_hidden ? Heroicon::OutlinedEye : Heroicon::OutlinedEyeSlash)
                    ->color('gray')
                    ->action(fn (Track $record) => $record->update(['is_hidden' => ! $record->is_hidden])),
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTracks::route('/'),
            'create' => CreateTrack::route('/create'),
            'edit' => EditTrack::route('/{record}/edit'),
        ];
    }
}
