<?php

namespace Tests\Feature\Parents;

use App\Support\Sms\AlphaSms;
use App\Support\Sms\Sms;
use App\Support\Sms\SmsFailed;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AlphaSmsTest extends TestCase
{
    private const URL = 'https://sms-provider.test/sendsms';

    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
        config([
            'services.sms.driver' => 'alpha',
            'services.sms.alpha.api_key' => 'test-key',
            'services.sms.alpha.sender_id' => null,
            'services.sms.alpha.url' => self::URL,
        ]);
    }

    public function test_alpha_is_a_driver(): void
    {
        $this->assertTrue(Sms::isConfigured());
        $this->assertInstanceOf(AlphaSms::class, Sms::make());
    }

    public function test_a_code_is_posted_with_the_number_alpha_sms_expects(): void
    {
        Http::fake([self::URL => Http::response(['error' => 0, 'msg' => 'Request successfully submitted', 'data' => ['request_id' => 1]])]);

        (new AlphaSms)->send('+8801712345678', 'শিশুপাঠ কোড ১২৩৪৫৬');

        Http::assertSent(fn (Request $request): bool => $request->method() === 'POST'
            && $request->url() === self::URL
            && $request->isForm()
            && $request->data() === ['api_key' => 'test-key', 'msg' => 'শিশুপাঠ কোড ১২৩৪৫৬', 'to' => '8801712345678']);
    }

    public function test_an_approved_sender_id_is_sent(): void
    {
        config(['services.sms.alpha.sender_id' => 'Shishupath']);
        Http::fake([self::URL => Http::response(['error' => 0])]);

        (new AlphaSms)->send('+8801712345678', 'x');

        Http::assertSent(fn (Request $request): bool => $request['sender_id'] === 'Shishupath');
    }

    public function test_a_refusal_fails_without_the_number_or_text(): void
    {
        Http::fake([self::URL => Http::response(['error' => 417, 'msg' => 'Insufficient balance for 8801712345678'])]);

        try {
            (new AlphaSms)->send('+8801712345678', 'secret 123456');
            $this->fail('No exception');
        } catch (SmsFailed $e) {
            $this->assertSame(417, $e->getCode());
            $this->assertStringNotContainsString('1712345678', $e->getMessage());
            $this->assertStringNotContainsString('123456', $e->getMessage());
        }
    }

    public function test_a_server_error_or_odd_answer_fails(): void
    {
        Http::fake([self::URL => Http::sequence()->push('down', 502)->push('not json', 200)]);

        foreach ([502, 200] as $status) {
            try {
                (new AlphaSms)->send('+8801712345678', 'x');
                $this->fail('No exception');
            } catch (SmsFailed $e) {
                $this->assertSame($status, $e->getCode());
            }
        }
    }

    public function test_no_key_sends_nothing(): void
    {
        config(['services.sms.alpha.api_key' => '']);
        Http::fake();

        $this->expectException(SmsFailed::class);

        try {
            (new AlphaSms)->send('+8801712345678', 'x');
        } finally {
            Http::assertNothingSent();
        }
    }
}
