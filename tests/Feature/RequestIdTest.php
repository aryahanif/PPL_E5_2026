<?php

namespace Tests\Feature;

use App\Http\Middleware\AssignRequestId;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Tests\TestCase;

class RequestIdTest extends TestCase
{
    public function test_web_response_has_request_id_and_version(): void
    {
        config()->set('app.version', 'minggu-9-test');

        $response = $this->get('/dev-login');

        $response->assertOk();
        $response->assertHeader('X-E5-Version', 'minggu-9-test');

        $requestId = $response->headers->get('X-Request-Id');

        $this->assertTrue(Str::isUuid($requestId));
    }

    public function test_api_error_response_has_both_headers(): void
    {
        $response = $this->getJson('/api/v1/me');

        $response->assertStatus(401);
        $response->assertHeader(
            'X-E5-Version',
            (string) config('app.version')
        );

        $requestId = $response->headers->get('X-Request-Id');

        $this->assertTrue(Str::isUuid($requestId));
    }

    public function test_valid_client_request_id_is_reused(): void
    {
        $requestId = '550e8400-e29b-41d4-a716-446655440000';

        $this->withHeader('X-Request-Id', $requestId)
            ->getJson('/api/v1/me')
            ->assertStatus(401)
            ->assertHeader('X-Request-Id', $requestId);
    }

    public function test_invalid_client_request_id_is_replaced(): void
    {
        $response = $this->withHeader('X-Request-Id', 'bukan-uuid')
            ->getJson('/api/v1/me');

        $response->assertStatus(401);

        $requestId = $response->headers->get('X-Request-Id');

        $this->assertNotSame('bukan-uuid', $requestId);
        $this->assertTrue(Str::isUuid($requestId));
    }

    public function test_missing_request_id_generates_unique_values(): void
    {
        $first = $this->getJson('/api/v1/me');
        $second = $this->getJson('/api/v1/me');

        $firstId = $first->headers->get('X-Request-Id');
        $secondId = $second->headers->get('X-Request-Id');

        $this->assertTrue(Str::isUuid($firstId));
        $this->assertTrue(Str::isUuid($secondId));
        $this->assertNotSame($firstId, $secondId);
    }

    public function test_request_id_is_available_to_code_and_logs(): void
    {
        $requestId = '550e8400-e29b-41d4-a716-446655440000';

        Log::spy();

        $request = Request::create(
            '/probe',
            'GET',
            [],
            [],
            [],
            ['HTTP_X_REQUEST_ID' => $requestId]
        );

        $response = (new AssignRequestId())->handle(
            $request,
            fn (Request $request) => response()->json([
                'requestId' => $request->attributes->get('requestId'),
            ])
        );

        $this->assertSame(
            $requestId,
            $request->attributes->get('requestId')
        );

        $this->assertSame(
            $requestId,
            json_decode($response->getContent(), true)['requestId']
        );

        Log::shouldHaveReceived('withContext')
            ->once()
            ->with(['requestId' => $requestId]);
    }

    public function test_successful_api_response_has_both_headers(): void
    {
        $response = $this
            ->withToken('mock-019a0000-f101-7000-8000-000000000007')
            ->getJson('/api/v1/me');

        $response->assertOk();
        $response->assertHeader(
            'X-E5-Version',
            (string) config('app.version')
        );

        $this->assertTrue(
            Str::isUuid($response->headers->get('X-Request-Id'))
        );
    }

    public function test_not_found_api_response_has_both_headers(): void
    {
        $response = $this->getJson('/api/v1/not-existing-endpoint');

        $response->assertStatus(404);
        $response->assertHeader(
            'X-E5-Version',
            (string) config('app.version')
        );

        $this->assertTrue(
            Str::isUuid($response->headers->get('X-Request-Id'))
        );
    }

    public function test_web_redirect_has_both_headers(): void
    {
        $response = $this->get('/projects');

        $response->assertStatus(302);
        $response->assertHeader(
            'X-E5-Version',
            (string) config('app.version')
        );

        $this->assertTrue(
            Str::isUuid($response->headers->get('X-Request-Id'))
        );
    }
}
