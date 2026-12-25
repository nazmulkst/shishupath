<?php

namespace Tests\Feature\Ops;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::get('/_test/scheme', fn (Request $request): string => $request->getScheme().' '.url('/'));
    }

    public function test_https_from_a_trusted_proxy_makes_https_links(): void
    {
        config(['trustedproxy.proxies' => '127.0.0.1,172.16.0.0/12']);

        $this->withServerVariables(['REMOTE_ADDR' => '172.17.0.1'])
            ->get('/_test/scheme', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertSeeText('https https://');
    }

    public function test_forwarded_headers_from_anyone_else_are_ignored(): void
    {
        config(['trustedproxy.proxies' => '127.0.0.1,172.16.0.0/12']);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->get('/_test/scheme', ['X-Forwarded-Proto' => 'https'])
            ->assertOk()
            ->assertSeeText('http http://');
    }

    public function test_no_proxy_is_trusted_unless_configured(): void
    {
        $this->assertNull(config('trustedproxy.proxies'));

        $this->withServerVariables(['REMOTE_ADDR' => '172.17.0.1'])
            ->get('/_test/scheme', ['X-Forwarded-Proto' => 'https'])
            ->assertSeeText('http http://');
    }
}
