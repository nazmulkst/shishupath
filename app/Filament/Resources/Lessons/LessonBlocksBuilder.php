<?php

namespace App\Filament\Resources\Lessons;

use App\Enums\BlockType;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;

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
            ->blocks(array_map(fn (BlockType $type): Block => self::block($type), BlockType::cases()))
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
                    Group::make([
                        Select::make('kind')
                            ->label(__('admin.blocks.diagram_kinds.equal_groups'))
                            ->options(['equal_groups' => __('admin.blocks.diagram_kinds.equal_groups')])
                            ->default('equal_groups')
                            ->required(),
                        TextInput::make('groups')->label(__('admin.blocks.groups'))->integer()->minValue(1)->maxValue(12)->required(),
                        TextInput::make('per_group')->label(__('admin.blocks.per_group'))->integer()->minValue(1)->maxValue(12)->required(),
                        TextInput::make('item')->label(__('admin.blocks.item'))->required(),
                    ])->statePath('diagram')->columns(4),
                ],
                BlockType::Steps => [
                    self::text('problem'),
                    self::steps(),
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
                        ])
                        ->minItems(2)
                        ->required(),
                    TextInput::make('answer')->label(__('admin.blocks.answer'))->required(),
                ],
                BlockType::Mistake => [self::text('wrong'), self::text('why'), self::text('fix'), self::character()],
                BlockType::Audio => [self::text('transcript')],
            });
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
