<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Models\MailSetting;
use App\Models\User;
use App\Support\Mail\MailEncryption;
use App\Support\Mail\MailProvider;
use App\Support\Mail\MailSettings;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\Mailer\Exception\ExceptionInterface;

/**
 * Email (SMTP) settings, admins only. A server saved here replaces the
 * .env mail settings; with Server empty the .env settings are used. The
 * password is stored encrypted and never sent back to the browser.
 *
 * @property-read Schema $form
 */
class MailSettingsPage extends Page
{
    protected static ?string $slug = 'mail-settings';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static ?int $navigationSort = 10;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && $user->role === UserRole::Admin;
    }

    public static function getNavigationGroup(): string
    {
        return __('admin.nav.settings');
    }

    public static function getNavigationLabel(): string
    {
        return __('admin.mail.title');
    }

    public function getTitle(): string
    {
        return __('admin.mail.title');
    }

    public function mount(): void
    {
        $setting = MailSetting::current();

        $this->form->fill([
            ...$setting->only(['provider', 'host', 'port', 'encryption', 'username', 'from_address', 'from_name']),
            'password' => null,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make(__('admin.mail.server'))
                    ->description(__('admin.mail.server_help'))
                    ->schema([
                        Text::make(fn (): string => $this->status()),
                        Select::make('provider')
                            ->label(__('admin.mail.provider'))
                            ->options(MailProvider::class)
                            ->live()
                            ->helperText(fn (?MailProvider $state): ?string => $state?->help())
                            ->afterStateUpdated(function (?MailProvider $state, Set $set): void {
                                if ($state === null) {
                                    return;
                                }

                                $preset = $state->preset();
                                $set('host', $preset['host']);
                                $set('port', $preset['port']);
                                $set('encryption', $preset['encryption']);

                                if ($preset['username'] !== null) {
                                    $set('username', $preset['username']);
                                }
                            }),
                        Grid::make(2)->schema([
                            TextInput::make('host')
                                ->label(__('admin.mail.host'))
                                ->placeholder('smtp.example.com')
                                ->maxLength(255)
                                ->regex('/^[A-Za-z0-9.-]+$/'),
                            TextInput::make('port')
                                ->label(__('admin.mail.port'))
                                ->integer()
                                ->minValue(1)
                                ->maxValue(65535)
                                ->required(fn (Get $get): bool => filled($get('host'))),
                            Select::make('encryption')
                                ->label(__('admin.mail.encryption'))
                                ->options(MailEncryption::class)
                                ->default(MailEncryption::StartTls)
                                ->selectablePlaceholder(false)
                                ->required(),
                            TextInput::make('username')
                                ->label(__('admin.mail.username'))
                                ->maxLength(255)
                                ->autocomplete('off'),
                            TextInput::make('password')
                                ->label(__('admin.mail.password'))
                                ->password()
                                ->revealable()
                                ->maxLength(1000)
                                ->autocomplete('new-password')
                                ->placeholder(fn (): ?string => filled(MailSetting::current()->password) ? __('admin.mail.password_saved') : null)
                                ->hintAction($this->removePasswordAction()),
                        ]),
                    ]),
                Section::make(__('admin.mail.sender'))
                    ->description(__('admin.mail.sender_help'))
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('from_address')
                                ->label(__('admin.mail.from_address'))
                                ->email()
                                ->maxLength(255)
                                ->placeholder(fn (): string => (string) $this->envFrom('address'))
                                ->required(fn (Get $get): bool => filled($get('host'))),
                            TextInput::make('from_name')
                                ->label(__('admin.mail.from_name'))
                                ->maxLength(255)
                                ->placeholder(fn (): string => (string) $this->envFrom('name')),
                        ]),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label(__('admin.mail.save'))->submit('save'),
                    ]),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(static::canAccess(), 403);

        $data = $this->form->getState();
        $setting = MailSetting::current();

        // A blank password keeps the saved one; "Remove" clears it.
        if (blank($data['password'] ?? null)) {
            unset($data['password']);
        }

        if (blank($data['host'] ?? null)) {
            $data['host'] = null;
        }

        $setting->fill($data)->save();
        MailSettings::refresh();

        $this->data['password'] = null;

        Notification::make()->title(__('admin.mail.saved'))->success()->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('sendTest')
                ->label(__('admin.mail.send_test'))
                ->icon(Heroicon::OutlinedPaperAirplane)
                ->modalDescription(__('admin.mail.send_test_help'))
                ->schema([
                    TextInput::make('to')
                        ->label(__('admin.mail.send_test_to'))
                        ->email()
                        ->required()
                        ->default(fn (): ?string => Filament::auth()->user()?->email),
                ])
                ->action(function (array $data): void {
                    abort_unless(static::canAccess(), 403);

                    MailSettings::refresh();

                    try {
                        Mail::raw(__('admin.mail.test_body', ['app' => config('app.name')]), function ($message) use ($data): void {
                            $message->to($data['to'])->subject(__('admin.mail.test_subject', ['app' => config('app.name')]));
                        });
                    } catch (ExceptionInterface $e) {
                        // Shown to the admin only; never logged, as servers repeat addresses in it.
                        Notification::make()
                            ->title(__('admin.mail.test_failed'))
                            ->body($e->getMessage())
                            ->danger()
                            ->persistent()
                            ->send();

                        return;
                    }

                    Notification::make()->title(__('admin.mail.test_sent', ['to' => $data['to']]))->success()->send();
                }),
        ];
    }

    private function removePasswordAction(): Action
    {
        return Action::make('removePassword')
            ->label(__('admin.mail.remove'))
            ->color('danger')
            ->requiresConfirmation()
            ->visible(fn (): bool => filled(MailSetting::current()->password))
            ->action(function (): void {
                abort_unless(static::canAccess(), 403);

                $setting = MailSetting::current();

                if ($setting->exists) {
                    $setting->update(['password' => null]);
                    MailSettings::refresh();
                }

                $this->data['password'] = null;

                Notification::make()->title(__('admin.mail.password_removed'))->success()->send();
            });
    }

    private function status(): string
    {
        $setting = MailSetting::current();

        if ($setting->isActive()) {
            return __('admin.mail.status_saved', ['host' => $setting->host]);
        }

        $env = config('mail.env_copy.default') ?? config('mail.default');
        $host = config('mail.env_copy.smtp.host') ?? config('mail.mailers.smtp.host');

        return $env === 'smtp'
            ? __('admin.mail.status_env_smtp', ['host' => $host])
            : __('admin.mail.status_env', ['mailer' => $env]);
    }

    private function envFrom(string $key): mixed
    {
        return config('mail.env_copy.from.'.$key) ?? config('mail.from.'.$key);
    }
}
