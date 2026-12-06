<?php

namespace Tests\Feature;

use App\Exceptions\ApiException;
use App\Integrations\Http\UpstreamCall;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** UpstreamCall: the one GET every live adapter (F-1, D-1, E-3, later E-4) makes. */
class UpstreamCallTest extends TestCase
{
    private const URL = 'http://upstream.test/api/v1/things/1';

    private function thrown(callable $call): ApiException
    {
        try {
            $call();
        } catch (ApiException $e) {
            return $e;
        }

        $this->fail('Expected ApiException');
    }

    public function test_401_and_403_are_503_naming_the_service(): void
    {
        foreach (['D-1' => 401, 'F-1' => 403, 'E-3' => 401, 'E-4' => 403] as $service => $status) {
            Http::fake(['upstream.test/*' => Http::response(['code' => 'X', 'message' => 'x'], $status)]);

            $e = $this->thrown(fn () => UpstreamCall::get($service, self::URL, [], 'token'));

            $this->assertSame(503, $e->status, $service);
            $this->assertSame('UPSTREAM_UNAVAILABLE', $e->errorCode, $service);
            $this->assertSame("Layanan {$service} menolak kredensial E-5", $e->getMessage());
        }
    }

    public function test_400_and_404_are_returned_to_the_caller(): void
    {
        Http::fake(['upstream.test/*' => Http::sequence()->push(['code' => 'BAD'], 400)->push(['code' => 'NONE'], 404)]);

        $this->assertSame(400, UpstreamCall::get('D-1', self::URL)->status());
        $this->assertSame(404, UpstreamCall::get('D-1', self::URL)->status());
    }

    public function test_a_refusal_can_be_handed_back_when_the_users_own_token_is_checked(): void
    {
        Http::fake(['upstream.test/*' => Http::response(['code' => 'INVALID_TOKEN'], 401)]);

        $this->assertSame(401, UpstreamCall::get('F-1', self::URL, [], 'users-token', passRefusal: true)->status());
    }

    public function test_the_request_id_of_the_request_being_served_is_forwarded_exactly(): void
    {
        $requestId = '550e8400-e29b-41d4-a716-446655440000';
        $this->app['request']->attributes->set('requestId', $requestId);
        Http::fake(['upstream.test/*' => Http::response(['ok' => true])]);

        UpstreamCall::get('D-1', self::URL);

        Http::assertSent(fn (Request $r) => $r->header('X-Request-Id') === [$requestId]);
    }

    public function test_without_a_request_id_no_header_is_sent_and_nothing_fails(): void
    {
        // Console commands and jobs: there is a request object, but AssignRequestId never ran.
        $this->assertNull($this->app['request']->attributes->get('requestId'));
        Http::fake(['upstream.test/*' => Http::response(['ok' => true])]);

        $this->assertSame(200, UpstreamCall::get('D-1', self::URL)->status());

        Http::assertSent(fn (Request $r) => ! $r->hasHeader('X-Request-Id'));
    }

    public function test_without_a_bound_request_nothing_fails(): void
    {
        $request = $this->app['request'];
        $this->app->offsetUnset('request');
        Http::fake(['upstream.test/*' => Http::response(['ok' => true])]);

        try {
            $this->assertSame(200, UpstreamCall::get('D-1', self::URL)->status());
        } finally {
            $this->app->instance('request', $request);
        }

        Http::assertSent(fn (Request $r) => ! $r->hasHeader('X-Request-Id'));
    }
}
