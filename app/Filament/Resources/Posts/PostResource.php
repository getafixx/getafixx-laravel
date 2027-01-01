<?php

namespace App\Filament\Resources\Posts;

use App\Filament\Resources\Posts\Pages\CreatePost;
use App\Filament\Resources\Posts\Pages\EditPost;
use App\Filament\Resources\Posts\Pages\ListPosts;
use App\Models\Post;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/** Blog posts (GFX-011), as Not That Spicy's post editor: content on the left, publishing on the right. */
class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?string $navigationLabel = 'Blog';

    protected static ?int $navigationSort = 3;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Grid::make(1)->columnSpan(2)->schema([
                Section::make()->schema([
                    TextInput::make('title')
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn (Get $get, Set $set, ?string $state, ?Post $record) => $record || filled($get('slug')) ? null : $set('slug', Str::slug((string) $state))),
                    TextInput::make('slug')
                        ->label('Address')
                        ->prefix('/blog/')
                        ->helperText('Changing it later keeps the old address working (it redirects).')
                        ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                        ->maxLength(100)
                        ->unique(ignoreRecord: true)
                        ->notIn(Post::RESERVED_SLUGS),
                    Textarea::make('excerpt')->rows(2)->maxLength(500)->helperText('Shown in lists and link previews; blank uses the start of the post.'),
                    RichEditor::make('body')
                        ->fileAttachmentsDisk('public')
                        ->fileAttachmentsDirectory('posts/attachments')
                        ->fileAttachmentsVisibility('public')
                        ->extraInputAttributes(['style' => 'min-height: 24rem']),
                ]),
            ]),
            Grid::make(1)->columnSpan(1)->schema([
                Section::make('Publishing')->schema([
                    Select::make('status')->options(Post::STATUSES)->default(Post::DRAFT)->required()->native(false),
                    DateTimePicker::make('published_at')->label('Date')->helperText('A later date: the post appears by itself then.'),
                    Select::make('post_category_id')
                        ->label('Category')
                        ->relationship('category', 'name')
                        ->createOptionForm([TextInput::make('name')->required()->maxLength(100)])
                        ->native(false),
                    TagsInput::make('tags'),
                ]),
                Section::make('Cover')->schema([
                    FileUpload::make('cover_image')->image()->disk('public')->directory('posts/covers')->visibility('public')->imageEditor(),
                    TextInput::make('cover_alt')->label('Alt text')->maxLength(255),
                ]),
                Section::make('Search and sharing')->collapsed()->schema([
                    TextInput::make('seo_title')->maxLength(70)->helperText('Blank uses the title.'),
                    Textarea::make('seo_description')->maxLength(300)->rows(3)->helperText('Blank uses the excerpt.'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('title')->searchable()->sortable()->description(fn (Post $record): string => '/blog/'.$record->slug),
                TextColumn::make('status')->badge()
                    ->state(fn (Post $record): string => $record->isLive() ? 'Live' : ($record->status === Post::PUBLISHED ? 'Scheduled' : 'Draft'))
                    ->color(fn (string $state): string => match ($state) {
                        'Live' => 'success',
                        'Scheduled' => 'primary',
                        default => 'gray',
                    }),
                TextColumn::make('category.name')->label('Category'),
                TextColumn::make('published_at')->label('Date')->dateTime('j M Y H:i')->sortable(),
            ])
            ->filters([SelectFilter::make('status')->options(Post::STATUSES)])
            ->defaultSort('updated_at', 'desc')
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPosts::route('/'),
            'create' => CreatePost::route('/create'),
            'edit' => EditPost::route('/{record}/edit'),
        ];
    }
}
