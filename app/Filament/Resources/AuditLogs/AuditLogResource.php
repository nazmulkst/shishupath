<?php

namespace App\Filament\Resources\AuditLogs;

use App\Filament\Resources\AuditLogs\Pages\ListAuditLogs;
use App\Models\AuditLog;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Read-only "who changed what" list, admins only (AuditLogPolicy).
 */
class AuditLogResource extends Resource
{
    protected static ?string $model = AuditLog::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?int $navigationSort = 9;

    public static function getModelLabel(): string
    {
        return __('admin.audit.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.audit.label');
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.people');
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->with('user'))
            ->defaultSort('id', 'desc')
            ->columns([
                TextColumn::make('created_at')->label(__('admin.audit.when'))->dateTime(),
                TextColumn::make('user.name')->label(__('admin.audit.user')),
                TextColumn::make('action')
                    ->label(__('admin.audit.action'))
                    ->formatStateUsing(fn (string $state): string => __('admin.audit.actions.'.$state))
                    ->badge(),
                TextColumn::make('auditable_type')
                    ->label(__('admin.audit.type'))
                    ->formatStateUsing(fn (string $state): string => class_basename($state)),
                TextColumn::make('auditable_id')->label(__('admin.audit.record')),
                TextColumn::make('changed')
                    ->label(__('admin.audit.changed'))
                    ->formatStateUsing(fn (AuditLog $record): string => implode(', ', $record->changed))
                    ->wrap(),
            ])
            ->filters([
                SelectFilter::make('action')->label(__('admin.audit.action'))->options([
                    'created' => __('admin.audit.actions.created'),
                    'updated' => __('admin.audit.actions.updated'),
                    'deleted' => __('admin.audit.actions.deleted'),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAuditLogs::route('/'),
        ];
    }
}
