<?php

namespace App\Filament\Resources\Chapters;

use App\Enums\LessonKind;
use App\Filament\Resources\Chapters\Pages\CreateChapter;
use App\Filament\Resources\Chapters\Pages\EditChapter;
use App\Filament\Resources\Chapters\Pages\ListChapters;
use App\Models\Chapter;
use App\Models\Course;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Validation\Rules\Unique;

class ChapterResource extends Resource
{
    protected static ?string $model = Chapter::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?int $navigationSort = 1;

    protected static ?string $recordTitleAttribute = 'title';

    public static function getModelLabel(): string
    {
        return __('admin.chapters.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.chapters.plural');
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.content');
    }

    /**
     * @return array<int, string>
     */
    public static function courseOptions(): array
    {
        return Course::query()
            ->with(['curriculumYear', 'schoolClass', 'subject'])
            ->get()
            ->mapWithKeys(fn (Course $course): array => [$course->id => self::courseLabel($course)])
            ->all();
    }

    public static function courseLabel(Course $course): string
    {
        return "{$course->curriculumYear->year} · {$course->schoolClass->name} · {$course->subject->name}";
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('course_id')
                    ->label(__('admin.chapters.course'))
                    ->options(fn (): array => self::courseOptions())
                    ->required(),
                TextInput::make('title')
                    ->label(__('admin.chapters.title'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('title_en')
                    ->label(__('admin.chapters.title_en'))
                    ->helperText(__('admin.chapters.title_en_help'))
                    ->maxLength(255),
                TextInput::make('slug')
                    ->label(__('admin.chapters.slug'))
                    ->required()
                    ->maxLength(100)
                    ->alphaDash()
                    ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, Get $get): Unique => $rule->where('course_id', $get('course_id'))),
                TextInput::make('position')
                    ->label(__('admin.chapters.position'))
                    ->integer()
                    ->minValue(1)
                    ->required(),
                Textarea::make('summary')
                    ->label(__('admin.chapters.summary'))
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with(['course.curriculumYear', 'course.schoolClass', 'course.subject'])->withCount(['lessons' => fn (Builder $query): Builder => $query->where('kind', LessonKind::Lesson)]))
            ->defaultSort('position')
            ->columns([
                TextColumn::make('course_id')
                    ->label(__('admin.chapters.course'))
                    ->formatStateUsing(fn (Chapter $record): string => self::courseLabel($record->course)),
                TextColumn::make('position')
                    ->label(__('admin.chapters.position'))
                    ->sortable(),
                TextColumn::make('title')
                    ->label(__('admin.chapters.title'))
                    ->searchable(),
                TextColumn::make('lessons_count')
                    ->label(__('admin.chapters.lessons_count')),
            ])
            ->recordActions([
                EditAction::make(),
                self::deleteAction(),
            ]);
    }

    /**
     * Deleting is refused while the chapter still has lessons or a quiz.
     */
    public static function deleteAction(): DeleteAction
    {
        return DeleteAction::make()
            ->before(function (DeleteAction $action, Chapter $record): void {
                if ($record->lessons()->exists()) {
                    Notification::make()->title(__('admin.chapters.has_lessons'))->danger()->send();
                    $action->cancel();
                }
            });
    }

    public static function getPages(): array
    {
        return [
            'index' => ListChapters::route('/'),
            'create' => CreateChapter::route('/create'),
            'edit' => EditChapter::route('/{record}/edit'),
        ];
    }
}
