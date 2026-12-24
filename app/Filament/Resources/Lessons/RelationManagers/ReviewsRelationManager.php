<?php

namespace App\Filament\Resources\Lessons\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only review history of a lesson.
 */
class ReviewsRelationManager extends RelationManager
{
    protected static string $relationship = 'reviews';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('admin.lessons.history');
    }

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('action')->label(__('admin.audit.action'))->badge(),
                TextColumn::make('user.name')->label(__('admin.lessons.by')),
                TextColumn::make('note')->label(__('admin.lessons.note'))->wrap(),
                TextColumn::make('created_at')->label(__('admin.lessons.when'))->since(),
            ]);
    }
}
