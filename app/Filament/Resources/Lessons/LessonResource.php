<?php

namespace App\Filament\Resources\Lessons;

use App\Enums\LessonKind;
use App\Enums\LessonStatus;
use App\Filament\Resources\Lessons\Pages\CreateLesson;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Filament\Resources\Lessons\Pages\ListLessons;
use App\Filament\Resources\Lessons\RelationManagers\ReviewsRelationManager;
use App\Models\Chapter;
use App\Models\Lesson;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class LessonResource extends Resource
{
    protected static ?string $model = Lesson::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getModelLabel(): string
    {
        return __('admin.lessons.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.lessons.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.content');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Chosen once. SaveLesson refuses a change on the server too.
                Select::make('kind')
                    ->label(__('admin.lessons.kind'))
                    ->options(LessonKind::class)
                    ->default(LessonKind::Lesson)
                    ->selectablePlaceholder(false)
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set): mixed => $set('content_blocks', []))
                    ->disabledOn('edit'),
                Select::make('chapter_id')
                    ->label(__('admin.lessons.chapter'))
                    ->options(fn (): array => Chapter::query()->orderBy('position')->pluck('title', 'id')->all())
                    ->required(),
                TextInput::make('title')
                    ->label(__('admin.lessons.title'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('slug')
                    ->label(__('admin.lessons.slug'))
                    ->required()
                    ->maxLength(100)
                    ->alphaDash()
                    ->notIn([LessonKind::QUIZ_SLUG])
                    ->visible(fn (Get $get): bool => self::kind($get) === LessonKind::Lesson)
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('chapter_id', $get('chapter_id'))),
                TextInput::make('position')
                    ->label(__('admin.lessons.position'))
                    ->integer()
                    ->minValue(1)
                    ->visible(fn (Get $get): bool => self::kind($get) === LessonKind::Lesson)
                    ->required(),
                LessonBlocksBuilder::make(),
            ]);
    }

    /**
     * The kind chosen in the form, which may be an enum or its value.
     */
    public static function kind(Get $get): LessonKind
    {
        $kind = $get('kind');

        return $kind instanceof LessonKind ? $kind : (LessonKind::tryFrom((string) $kind) ?? LessonKind::Lesson);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['chapter', 'editor', 'publishedVersion']))
            ->defaultSort('updated_at', 'desc')
            ->columns([
                TextColumn::make('chapter.title')->label(__('admin.lessons.chapter')),
                TextColumn::make('title')->label(__('admin.lessons.title'))->searchable(),
                TextColumn::make('kind')->label(__('admin.lessons.kind'))->badge(),
                TextColumn::make('status')->label(__('admin.lessons.status'))->badge(),
                TextColumn::make('published_version_id')
                    ->label(__('admin.lessons.live'))
                    ->badge()
                    ->color(fn (Lesson $record): string => $record->isLive() ? 'success' : 'gray')
                    ->state(fn (Lesson $record): string => $record->publishedVersion !== null
                        ? __('admin.lessons.version', ['number' => $record->publishedVersion->version])
                        : __('admin.lessons.not_live')),
                TextColumn::make('editor.name')->label(__('admin.lessons.updated_by')),
                TextColumn::make('updated_at')->label(__('admin.lessons.updated_at'))->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('chapter_id')
                    ->label(__('admin.lessons.chapter'))
                    ->options(fn (): array => Chapter::query()->orderBy('position')->pluck('title', 'id')->all()),
                SelectFilter::make('kind')->label(__('admin.lessons.kind'))->options(LessonKind::class),
                SelectFilter::make('status')->label(__('admin.lessons.status'))->options(LessonStatus::class),
            ])
            ->recordActions([
                EditAction::make(),
                self::deleteAction(),
            ]);
    }

    /**
     * A lesson that was ever published keeps its history and can't be deleted.
     */
    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->before(function (DeleteAction $action, Lesson $record): void {
                if ($record->versions()->exists()) {
                    Notification::make()->title(__('admin.lessons.has_versions'))->danger()->send();
                    $action->cancel();
                }
            });
    }

    public static function getRelations(): array
    {
        return [ReviewsRelationManager::class];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListLessons::route('/'),
            'create' => CreateLesson::route('/create'),
            'edit' => EditLesson::route('/{record}/edit'),
        ];
    }
}
