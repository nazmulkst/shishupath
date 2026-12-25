<?php

namespace Tests\Feature\Parents;

use App\Http\Middleware\StrictContentSecurityPolicy;
use App\Models\ChildProfile;
use App\Models\User;
use App\Support\AccountMail;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Defer\DeferredCallbackCollection;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\Mailer\Exception\TransportException;
use Tests\TestCase;

class AccountPagesPrivacyTest extends TestCase
{
    use Concerns;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Vite::useHotFile(storage_path('framework/testing/no-vite-hot-file'));
    }

    public function test_account_pages_are_never_cached_indexed_or_scripted(): void
    {
        foreach (['/login', '/register', '/forgot-password', '/reset-password/abc'] as $url) {
            $this->assertPrivatePage($url);
        }

        $parent = $this->parentWithConsent();
        $child = ChildProfile::factory()->for($parent)->create();
        $this->actingAs($parent);

        foreach (['/parent', '/parent/consent', '/parent/delete', '/parent/children/create', "/parent/children/{$child->id}/edit", "/parent/children/{$child->id}/delete"] as $url) {
            $this->assertPrivatePage($url);
        }
    }

    public function test_the_privacy_page_is_public_and_sets_no_cookie(): void
    {
        $response = $this->get('/privacy')->assertOk()->assertSee(__('privacy.title'));

        $this->assertSame([], $response->headers->getCookies());
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
    }

    public function test_a_failed_query_is_logged_without_its_values(): void
    {
        $log = $this->captureLog();

        User::factory()->create(['email' => 'ma@example.test']);
        try {
            User::query()->getConnection()->transaction(fn () => User::factory()->create(['email' => 'ma@example.test']));
            $this->fail('A second account was created.');
        } catch (QueryException $e) {
            $this->assertStringContainsString('ma@example.test', $e->getMessage());
            report($e);
        }

        $this->assertStringContainsString('23505', $log->text);
        $this->assertStringNotContainsString('ma@example.test', $log->text);
    }

    public function test_a_failed_email_is_logged_without_the_address(): void
    {
        $log = $this->captureLog();

        AccountMail::send(fn () => throw new TransportException('550 <ma@example.test> unknown', 550));
        app(DeferredCallbackCollection::class)->invoke();

        $this->assertStringContainsString('550', $log->text);
        $this->assertStringNotContainsString('ma@example.test', $log->text);
    }

    public function test_error_traces_leave_out_function_arguments(): void
    {
        $this->assertSame('1', ini_get('zend.exception_ignore_args'));
    }

    private function captureLog(): object
    {
        $log = new class
        {
            public string $text = '';
        };
        Log::listen(function ($message) use ($log): void {
            $log->text .= $message->message.json_encode($message->context, JSON_UNESCAPED_SLASHES);
        });

        return $log;
    }

    private function assertPrivatePage(string $url): void
    {
        $response = $this->get($url)->assertOk();
        $html = (string) $response->getContent();

        $response->assertHeader('Content-Security-Policy', StrictContentSecurityPolicy::POLICY);
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'), $url);
        $this->assertStringContainsString('noindex', $html, $url);
        // Only the parent's own page has a script: choosing the child on this phone.
        $this->assertSame($url === '/parent' ? 1 : 0, substr_count($html, '<script'), $url);
        $this->assertSame(0, preg_match('/<script(?![^>]*\/progress-)/', $html), $url);
        $this->assertDoesNotMatchRegularExpression('/parents\.[a-z_]+\.?[a-z_]*</', $html, "Missing text on {$url}");
        $this->assertLessThan(51200, strlen($html), $url);
    }
}
