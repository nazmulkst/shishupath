<?php

namespace Tests\Feature\Staff;

use App\Filament\Pages\MailSettingsPage;
use App\Models\AuditLog;
use App\Models\MailSetting;
use App\Models\User;
use App\Support\Mail\MailEncryption;
use App\Support\Mail\MailProvider;
use App\Support\Mail\MailSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MailSettingsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array<string, array{string}>
     */
    public static function nonAdminRoles(): array
    {
        return ['editor' => ['editor'], 'reviewer' => ['reviewer']];
    }

    #[DataProvider('nonAdminRoles')]
    public function test_only_admins_can_open_the_page(string $role): void
    {
        $this->actingAs(User::factory()->{$role}()->create())->get('/admin/mail-settings')->assertForbidden();
    }

    public function test_an_admin_can_open_the_page(): void
    {
        $this->actingAs(User::factory()->admin()->create())
            ->get('/admin/mail-settings')
            ->assertOk()
            ->assertSee(__('admin.mail.title'))
            ->assertSee('Brevo (Sendinblue)');
    }

    #[DataProvider('nonAdminRoles')]
    public function test_non_admins_cannot_use_the_page_component(string $role): void
    {
        $this->actingAs(User::factory()->{$role}()->create());

        Livewire::test(MailSettingsPage::class)->assertForbidden();
    }

    #[DataProvider('nonAdminRoles')]
    public function test_an_open_page_stops_working_for_a_non_admin(string $role): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $page = Livewire::test(MailSettingsPage::class);

        // Same open page, now with a non-admin signed in.
        $this->actingAs(User::factory()->{$role}()->create());
        $page->set('data.host', 'evil.example.com')->call('save')->assertNotFound();

        $this->assertSame(0, MailSetting::count());
    }

    public function test_choosing_a_provider_fills_its_server(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(MailSettingsPage::class)
            ->fillForm(['provider' => MailProvider::Brevo->value])
            ->assertSchemaStateSet([
                'host' => 'smtp-relay.brevo.com',
                'port' => 587,
                'encryption' => MailEncryption::StartTls,
            ], 'form')
            ->fillForm(['provider' => MailProvider::Resend->value])
            ->assertSchemaStateSet(['host' => 'smtp.resend.com', 'username' => 'resend'], 'form');
    }

    public function test_an_admin_saves_brevo_and_mail_uses_it(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        $this->saveBrevo();

        $setting = MailSetting::current();
        $this->assertSame('smtp-relay.brevo.com', $setting->host);
        $this->assertSame('the-smtp-key', $setting->password);

        // Stored encrypted, never as the plain key.
        $raw = DB::table('mail_settings')->value('password');
        $this->assertIsString($raw);
        $this->assertStringNotContainsString('the-smtp-key', $raw);

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp-relay.brevo.com', config('mail.mailers.smtp.host'));
        $this->assertSame(587, config('mail.mailers.smtp.port'));
        $this->assertSame('login@smtp-brevo.com', config('mail.mailers.smtp.username'));
        $this->assertSame('the-smtp-key', config('mail.mailers.smtp.password'));
        $this->assertTrue(config('mail.mailers.smtp.require_tls'));
        $this->assertSame('no-reply@shishupath.test', config('mail.from.address'));

        // Field names only in the audit log, never values.
        $log = AuditLog::where('auditable_type', (new MailSetting)->getMorphClass())->sole();
        $this->assertContains('password', $log->changed);
        $this->assertStringNotContainsString('the-smtp-key', json_encode($log->toArray()) ?: '');
    }

    public function test_the_saved_password_is_never_sent_to_the_browser(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->saveBrevo();

        $this->get('/admin/mail-settings')
            ->assertOk()
            ->assertDontSee('the-smtp-key')
            ->assertSee(__('admin.mail.password_saved'));

        Livewire::test(MailSettingsPage::class)->assertSet('data.password', null);
    }

    public function test_a_blank_password_keeps_the_saved_one(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->saveBrevo();

        Livewire::test(MailSettingsPage::class)
            ->fillForm(['from_name' => 'শিশুপাঠ', 'password' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('the-smtp-key', MailSetting::current()->password);
        $this->assertSame('শিশুপাঠ', MailSetting::current()->from_name);
    }

    public function test_remove_clears_the_saved_password(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $this->saveBrevo();

        Livewire::test(MailSettingsPage::class)
            ->callAction([['name' => 'removePassword', 'context' => ['schemaComponent' => 'form.password']]]);

        $this->assertNull(MailSetting::current()->password);
    }

    public function test_an_empty_server_goes_back_to_env(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $envDefault = config('mail.default');
        $this->saveBrevo();

        Livewire::test(MailSettingsPage::class)
            ->fillForm(['host' => ''])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertFalse(MailSetting::current()->isActive());
        $this->assertSame($envDefault, config('mail.default'));
        $this->assertNotSame('smtp-relay.brevo.com', config('mail.mailers.smtp.host'));
    }

    public function test_a_server_needs_a_port_and_a_sender(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(MailSettingsPage::class)
            ->fillForm(['host' => 'smtp.example.com', 'port' => null, 'from_address' => null])
            ->call('save')
            ->assertHasFormErrors(['port' => 'required', 'from_address' => 'required']);
    }

    public function test_the_admin_can_send_a_test_email(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(MailSettingsPage::class)
            ->callAction('sendTest', ['to' => 'owner@example.test'])
            ->assertHasNoActionErrors()
            ->assertNotified(__('admin.mail.test_sent', ['to' => 'owner@example.test']));
    }

    public function test_settings_apply_when_mail_is_first_used(): void
    {
        MailSetting::create([
            'provider' => MailProvider::SendPulse,
            'host' => 'smtp-pulse.com',
            'port' => 465,
            'encryption' => MailEncryption::Ssl,
            'username' => 'user',
            'password' => 'secret',
            'from_address' => 'hello@shishupath.test',
        ]);

        $this->app->forgetInstance('mail.manager');
        $this->app->make('mail.manager');

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('smtp-pulse.com', config('mail.mailers.smtp.host'));
    }

    public function test_without_a_saved_server_env_stays(): void
    {
        $before = config('mail.mailers.smtp');
        MailSettings::apply();

        $this->assertSame('array', config('mail.default'));
        $this->assertSame($before, config('mail.mailers.smtp'));
    }

    public function test_public_pages_never_read_the_mail_settings(): void
    {
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $this->get('/')->assertOk();

        $this->assertEmpty(array_filter($queries, fn (string $sql): bool => str_contains($sql, 'mail_settings')));
    }

    private function saveBrevo(): void
    {
        Livewire::test(MailSettingsPage::class)
            ->fillForm([
                'provider' => MailProvider::Brevo->value,
                'username' => 'login@smtp-brevo.com',
                'password' => 'the-smtp-key',
                'from_address' => 'no-reply@shishupath.test',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified(__('admin.mail.saved'));
    }
}
