<?php

namespace App\Filament\Resources\Lessons;

use App\Actions\Media\StoreAudio;
use App\Enums\BlockType;
use App\Enums\LessonKind;
use App\Models\Media;
use App\Models\User;
use App\Support\AudioCheck;
use App\Support\BanglaDigits;
use App\Support\ColumnSum;
use App\Support\Diagram;
use App\Support\Measure;
use Closure;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Utilities\Get;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

/**
 * The lesson block editor. One Builder block per BlockType; the fields
 * mirror BlockType::rules(), which SaveLesson checks again on the server.
 */
class LessonBlocksBuilder
{
    public static function make(): Builder
    {
        return Builder::make('content_blocks')
            ->label(__('admin.lessons.blocks'))
            ->addActionLabel(__('admin.lessons.add_block'))
            ->blocks(fn (Get $get): array => array_map(
                fn (BlockType $type): Block => self::block($type),
                BlockType::allowedIn(LessonResource::kind($get)),
            ))
            ->maxItems(fn (Get $get): ?int => LessonResource::kind($get) === LessonKind::Quiz ? 1 : null)
            ->collapsible()
            ->cloneable()
            ->columnSpanFull();
    }

    private static function block(BlockType $type): Block
    {
        return Block::make($type->value)
            ->label(__('admin.blocks.'.$type->value))
            ->schema(match ($type) {
                BlockType::Objectives, BlockType::Summary => [self::items()],
                BlockType::Story, BlockType::Explanation => [self::text('text'), self::character()],
                BlockType::Visual => [
                    TextInput::make('caption')->label(__('admin.blocks.caption'))->required(),
                    self::diagram(),
                ],
                BlockType::Steps => [
                    self::text('problem'),
                    self::steps(),
                    self::column(),
                    TextInput::make('answer')->label(__('admin.blocks.answer'))->required(),
                    self::character(),
                ],
                BlockType::Methods => [
                    self::text('problem'),
                    Repeater::make('methods')
                        ->label(__('admin.blocks.methods_list'))
                        ->schema([
                            TextInput::make('name')->label(__('admin.blocks.method_name'))->required(),
                            self::steps(),
                            self::column(),
                        ])
                        ->minItems(2)
                        ->required(),
                    TextInput::make('answer')->label(__('admin.blocks.answer'))->required(),
                ],
                BlockType::Mistake => [self::text('wrong'), self::text('why'), self::text('fix'), self::character()],
                BlockType::Audio => [self::audioLines()],
                BlockType::Practice => [self::questions(1, BlockType::MAX_PRACTICE_QUESTIONS)],
                BlockType::Quiz => [self::questions(BlockType::MIN_QUIZ_QUESTIONS, BlockType::MAX_QUIZ_QUESTIONS)],
            });
    }

    /**
     * The picture's kind decides which fields it needs (App\Support\Diagram).
     */
    private static function diagram(): Group
    {
        $is = fn (string $kind): Closure => fn (Get $get): bool => $get('kind') === $kind;
        $number = fn (string $name, string $kind): TextInput => TextInput::make($name)
            ->label(__('admin.diagram.'.$name))->integer()->required()->visible($is($kind));

        return Group::make([
            Select::make('kind')
                ->label(__('admin.blocks.diagram_kind'))
                ->options(collect(array_keys(Diagram::FIELDS))->mapWithKeys(fn (string $kind): array => [$kind => __('admin.blocks.diagram_kinds.'.$kind)])->all())
                ->default('equal_groups')
                ->live()
                ->required(),
            TextInput::make('groups')->label(__('admin.blocks.groups'))->integer()->minValue(1)->maxValue(12)->required()->visible($is('equal_groups')),
            TextInput::make('per_group')->label(__('admin.blocks.per_group'))->integer()->minValue(1)->maxValue(12)->required()->visible($is('equal_groups')),
            TextInput::make('item')->label(__('admin.blocks.item'))->required()->visible($is('equal_groups')),
            TextInput::make('number')->label(__('admin.diagram.number'))->maxLength(20)->required()->visible($is('place_value')),
            Select::make('system')
                ->label(__('admin.diagram.system'))
                ->options(['local' => __('admin.diagram.systems.local'), 'international' => __('admin.diagram.systems.international')])
                ->default('local')
                ->required()
                ->visible($is('place_value')),
            self::operator()->required()->visible(fn (Get $get): bool => in_array($get('kind'), ['column', 'measure_sum'], true)),
            self::sumNumbers()->visible($is('column')),
            $number('from', 'number_line'),
            $number('step', 'number_line'),
            $number('jumps', 'number_line'),
            $number('mark', 'number_line')->required(false),
            TextInput::make('of')->label(__('admin.diagram.of'))->integer()->required()
                ->visible(fn (Get $get): bool => in_array($get('kind'), ['factor_pairs', 'factor_tree'], true)),
            Repeater::make('fractions')
                ->label(__('admin.diagram.fractions'))
                ->simple(TextInput::make('fraction')->placeholder('৩/৪')->maxLength(10)->required())
                ->minItems(1)
                ->maxItems(Diagram::MAX_FRACTIONS)
                ->visible(fn (Get $get): bool => in_array($get('kind'), ['fraction_bars', 'fraction_circles'], true)),
            $number('start', 'decimal_line'),
            $number('wholes', 'decimal_line'),
            Repeater::make('points')
                ->label(__('admin.diagram.points'))
                ->simple(TextInput::make('point')->placeholder('২.৮')->maxLength(10)->required())
                ->minItems(1)
                ->maxItems(3)
                ->visible($is('decimal_line')),
            $number('last', 'number_grid'),
            Select::make('marked')
                ->label(__('admin.diagram.marked'))
                ->options(collect(Diagram::MARKED)->mapWithKeys(fn (string $what): array => [$what => __('admin.diagram.marks.'.$what)])->all())
                ->live()
                ->required()
                ->visible($is('number_grid')),
            TextInput::make('multiples_of')->label(__('admin.diagram.multiples_of'))->integer()->required()
                ->visible(fn (Get $get): bool => $get('kind') === 'number_grid' && $get('marked') === 'multiples'),
            ...self::measureAndShapeFields($is, $number),
        ])->statePath('diagram')->columns(4);
    }

    /**
     * Fields for the pictures of measuring, geometry and data.
     *
     * @param  Closure(string): Closure  $is
     * @param  Closure(string, string): TextInput  $number
     * @return list<Select|TextInput|Repeater>
     */
    private static function measureAndShapeFields(Closure $is, Closure $number): array
    {
        $choice = fn (string $name, string $kind, array $options): Select => Select::make($name)
            ->label(__('admin.diagram.'.$name))->options($options)->required()->visible($is($kind));
        $list = fn (string $name, string $kind, string $example, int $min, int $max): Repeater => Repeater::make($name)
            ->label(__('admin.diagram.'.$name))
            ->simple(TextInput::make('item')->placeholder($example)->maxLength(20)->required())
            ->minItems($min)->maxItems($max)->defaultItems($min)->visible($is($kind));
        $hasData = fn (Get $get): bool => in_array($get('kind'), ['tally', 'bar_chart'], true);
        $unit = fn (string $name): string => __('lesson.units.'.$name);

        return [
            $choice('measure', 'units', __('admin.diagram.measures')),
            $choice('columns', 'measure_sum', array_map(
                fn (array $units): string => implode(' ', array_map($unit, array_keys($units))),
                Measure::COLUMNS,
            )),
            $list('amounts', 'measure_sum', '৩ ৪০০', 2, 3),
            $number('length', 'rectangle'),
            $number('width', 'rectangle'),
            $choice('unit', 'rectangle', ['cm' => $unit('cm'), 'm' => $unit('m')]),
            $list('rows', 'squares', '১১০', 1, 8),
            $list('times', 'clocks', '৩:৩০', 1, 2),
            $number('year', 'calendar'),
            $number('month', 'calendar'),
            $number('day', 'calendar')->required(false),
            $number('angle', 'protractor'),
            Repeater::make('angles')
                ->label(__('admin.diagram.angles'))
                ->simple(TextInput::make('item')->integer()->required())
                ->minItems(1)->maxItems(4)->visible($is('angles')),
            $choice('relation', 'lines', __('admin.diagram.relations')),
            $choice('by', 'triangles', __('admin.diagram.by_options')),
            $list('triangles', 'triangles', '৭ ৫ ৪', 1, 4),
            Repeater::make('shapes')
                ->label(__('admin.diagram.shapes'))
                ->simple(Select::make('item')->options(__('admin.diagram.shape_names'))->required())
                ->minItems(3)->maxItems(14)->defaultItems(3)->visible($is('shape_row')),
            $choice('figure', 'sticks', __('admin.diagram.figure_names')),
            $number('figures', 'sticks'),
            TextInput::make('across')->label(__('admin.diagram.across'))->maxLength(30)->required()->visible($hasData),
            TextInput::make('up')->label(__('admin.diagram.up'))->maxLength(30)->required()->visible($hasData),
            $choice('scale', 'bar_chart', array_map(BanglaDigits::convert(...), [1 => 1, 2 => 2, 5 => 5, 10 => 10])),
            Repeater::make('data')
                ->label(__('admin.diagram.data'))
                ->schema([
                    TextInput::make('label')->label(__('admin.diagram.label'))->maxLength(30)->required(),
                    TextInput::make('value')->label(__('admin.diagram.value'))->integer()->required(),
                ])
                ->columns(2)->minItems(2)->maxItems(6)->defaultItems(2)->columnSpanFull()->visible($hasData),
        ];
    }

    /**
     * An optional sum written in columns, under the steps. The answer and
     * the carried digits are worked out by the site.
     */
    private static function column(): Group
    {
        return Group::make([
            self::operator()->label(__('admin.diagram.optional_column'))->live(),
            self::sumNumbers()->visible(fn (Get $get): bool => filled($get('op'))),
        ])->statePath('column')->columns(2);
    }

    private static function operator(): Select
    {
        return Select::make('op')->label(__('admin.diagram.op'))->options(ColumnSum::OPERATORS);
    }

    private static function sumNumbers(): Repeater
    {
        return Repeater::make('numbers')
            ->label(__('admin.diagram.numbers'))
            ->simple(TextInput::make('number')->maxLength(12)->required())
            ->minItems(2)
            ->maxItems(4)
            ->defaultItems(2);
    }

    /**
     * Practice or quiz questions. Every wrong choice and each common wrong number
     * carries its own explanation, so a wrong answer teaches too.
     */
    private static function questions(int $min, int $max): Repeater
    {
        $isChoice = fn (Get $get): bool => $get('kind') === 'choice';
        $isNumber = fn (Get $get): bool => $get('kind') === 'number';

        return Repeater::make('questions')
            ->label(__('admin.blocks.questions'))
            ->schema([
                Select::make('kind')
                    ->label(__('admin.blocks.kind'))
                    ->options([
                        'choice' => __('admin.blocks.kinds.choice'),
                        'number' => __('admin.blocks.kinds.number'),
                    ])
                    ->default('choice')
                    ->live()
                    ->required(),
                Textarea::make('prompt')->label(__('admin.blocks.prompt'))->rows(2)->maxLength(500)->required(),
                Repeater::make('options')
                    ->label(__('admin.blocks.options'))
                    ->schema([
                        TextInput::make('text')->label(__('admin.blocks.option_text'))->maxLength(200)->required(),
                        Toggle::make('correct')->label(__('admin.blocks.correct'))->default(false),
                        Textarea::make('feedback')->label(__('admin.blocks.option_feedback'))->rows(2)->maxLength(500)->required(),
                    ])
                    ->minItems(2)
                    ->maxItems(4)
                    ->defaultItems(3)
                    ->visible($isChoice),
                TextInput::make('answer')->label(__('admin.blocks.answer_number'))->maxLength(20)->required()->visible($isNumber),
                Repeater::make('mistakes')
                    ->label(__('admin.blocks.mistakes'))
                    ->schema([
                        TextInput::make('value')->label(__('admin.blocks.mistake_value'))->maxLength(20)->required(),
                        Textarea::make('feedback')->label(__('admin.blocks.mistake_feedback'))->rows(2)->maxLength(500)->required(),
                    ])
                    ->maxItems(4)
                    ->defaultItems(0)
                    ->visible($isNumber),
                Textarea::make('hint')->label(__('admin.blocks.hint'))->rows(2)->maxLength(500)->required()->visible($isNumber),
                Textarea::make('explain')->label(__('admin.blocks.explain'))->rows(2)->maxLength(1000)->required(),
            ])
            ->minItems($min)
            ->maxItems($max)
            ->defaultItems($min)
            ->collapsible()
            ->required();
    }

    /**
     * English words or sentences, each with an optional Bangla meaning and
     * its own MP3 clip. Clips are stored in the database by StoreAudio; the
     * field keeps only the clip's id.
     */
    private static function audioLines(): Repeater
    {
        return Repeater::make('lines')
            ->label(__('admin.blocks.lines'))
            ->schema([
                TextInput::make('en')->label(__('admin.blocks.en'))->maxLength(200)->required(),
                TextInput::make('bn')->label(__('admin.blocks.bn'))->maxLength(200),
                FileUpload::make('audio')
                    ->label(__('admin.blocks.audio_file'))
                    ->helperText(__('admin.blocks.audio_help', [
                        'kb' => intdiv(AudioCheck::MAX_BYTES, 1024),
                        'seconds' => intdiv(AudioCheck::MAX_MS, 1000),
                    ]))
                    ->acceptedFileTypes(['audio/mpeg'])
                    // Clips live in the database, not on a disk.
                    ->fetchFileInformation(false)
                    ->maxSize(intdiv(AudioCheck::MAX_BYTES, 1024))
                    ->rules([
                        fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                            if ($value instanceof TemporaryUploadedFile) {
                                $problem = AudioCheck::problem((string) $value->get());

                                if ($problem !== null) {
                                    $fail($problem);
                                }
                            }
                        },
                    ])
                    ->saveUploadedFileUsing(function (TemporaryUploadedFile $file): string {
                        /** @var User $user */
                        $user = auth()->user();

                        return (string) app(StoreAudio::class)->handle($user, (string) $file->get())->id;
                    })
                    ->getUploadedFileUsing(function (string|int $file): ?array {
                        $media = Media::query()->whereKey((int) $file)->where('mime_type', 'audio/mpeg')->first();

                        return $media === null ? null : [
                            'name' => 'audio-'.$media->id.'.mp3',
                            'size' => $media->size_bytes,
                            'type' => 'audio/mpeg',
                            'url' => route('filament.admin.media.audio', $media),
                        ];
                    })
                    // Clips are never deleted from the database here: a
                    // published version may still play them.
                    ->deleteUploadedFileUsing(fn (): null => null),
            ])
            ->minItems(1)
            ->maxItems(BlockType::MAX_AUDIO_LINES)
            ->required();
    }

    private static function text(string $name): Textarea
    {
        return Textarea::make($name)->label(__('admin.blocks.'.$name))->rows(3)->required();
    }

    private static function items(): Repeater
    {
        return Repeater::make('items')
            ->label(__('admin.blocks.items'))
            ->simple(TextInput::make('item')->required())
            ->minItems(1)
            ->required();
    }

    private static function steps(): Repeater
    {
        return Repeater::make('steps')
            ->label(__('admin.blocks.steps_list'))
            ->schema([
                Textarea::make('text')->label(__('admin.blocks.text'))->rows(2)->required(),
                TextInput::make('math')->label(__('admin.blocks.math')),
            ])
            ->minItems(1)
            ->required();
    }

    private static function character(): Select
    {
        return Select::make('character')
            ->label(__('admin.blocks.character'))
            ->options(collect(BlockType::CHARACTERS)->mapWithKeys(fn (string $c): array => [$c => __('admin.blocks.characters.'.$c)])->all());
    }
}
