<?php

namespace App\Filament\Resources\Staff;

use App\Enums\UserRole;
use App\Filament\Resources\Staff\Pages\CreateStaff;
use App\Filament\Resources\Staff\Pages\EditStaff;
use App\Filament\Resources\Staff\Pages\ListStaff;
use App\Models\User;
use BackedEnum;
use Closure;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/**
 * Staff accounts (editors, reviewers, admins). Only admins may use it;
 * see UserPolicy.
 */
class StaffResource extends Resource
{
    protected static ?string $model = User::class;

    protected static ?string $slug = 'staff';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUsers;

    protected static ?string $recordTitleAttribute = 'name';

    protected static ?int $navigationSort = 8;

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.people');
    }

    public static function getModelLabel(): string
    {
        return __('admin.staff.label');
    }

    public static function getPluralModelLabel(): string
    {
        return __('admin.staff.plural');
    }

    /**
     * @return Builder<User>
     */
    public static function getEloquentQuery(): Builder
    {
        return User::query()->whereNotNull('role');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label(__('admin.staff.name'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('email')
                    ->label(__('admin.staff.email'))
                    ->email()
                    ->required()
                    ->maxLength(255)
                    ->unique(ignoreRecord: true),
                Select::make('role')
                    ->label(__('admin.staff.role'))
                    ->options(UserRole::class)
                    ->required()
                    ->rule(fn (?User $record): Closure => function (string $attribute, mixed $value, Closure $fail) use ($record): void {
                        if ($record !== null && static::isLastAdmin($record) && $value !== UserRole::Admin->value) {
                            $fail(__('admin.staff.last_admin'));
                        }
                    }),
                TextInput::make('password')
                    ->label(__('admin.staff.password'))
                    ->password()
                    ->revealable()
                    ->minLength(12)
                    ->maxLength(255)
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->dehydrated(fn (?string $state): bool => filled($state))
                    ->helperText(fn (string $operation): ?string => $operation === 'edit' ? __('admin.staff.password_help') : null),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->label(__('admin.staff.name'))
                    ->searchable(),
                TextColumn::make('email')
                    ->label(__('admin.staff.email'))
                    ->searchable(),
                TextColumn::make('role')
                    ->label(__('admin.staff.role'))
                    ->badge(),
                IconColumn::make('app_authentication_secret')
                    ->label(__('admin.staff.mfa'))
                    ->state(fn (User $record): bool => filled($record->app_authentication_secret))
                    ->boolean(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function isLastAdmin(User $user): bool
    {
        return $user->role === UserRole::Admin
            && User::where('role', UserRole::Admin)->count() === 1;
    }

    public static function getPages(): array
    {
        return [
            'index' => ListStaff::route('/'),
            'create' => CreateStaff::route('/create'),
            'edit' => EditStaff::route('/{record}/edit'),
        ];
    }
}
