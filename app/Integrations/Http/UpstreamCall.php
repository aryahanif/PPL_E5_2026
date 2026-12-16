<?php

namespace App\Integrations\Http;

use App\Exceptions\ApiException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * One call to another group's service (F-1, D-1, E-3, later E-4): a GET, or a POST with a JSON body
 * (only F-1's POST /auth/login so far). Request bodies are never logged: they may hold a password.
 *
 * - Network failures, 5xx and a refused credential (401/403) become 503 UPSTREAM_UNAVAILABLE,
 *   never "not found": a down or refusing service must not look like a missing record.
 *   $passRefusal = true hands 401/403 back to the caller instead; only for a call that checks
 *   the user's own credential (F-1 authentication), where a refusal means "not logged in".
 * - The request id of the request being served (AssignRequestId) is sent as X-Request-Id, so the
 *   other group's logs can be matched with E-5's logs and audit. Outside a request nothing is sent.
 * - Other 2xx and 4xx answers are returned for the caller to interpret.
 */
final class UpstreamCall
{
    public static function get(string $service, string $url, array $query = [], ?string $token = null, int $timeout = 3, bool $passRefusal = false): Response
    {
        return self::send($service, 'GET', $url, $query, $token, $timeout, $passRefusal);
    }

    /** @param array<string, mixed> $body sent as JSON */
    public static function post(string $service, string $url, array $body = [], ?string $token = null, int $timeout = 3, bool $passRefusal = false): Response
    {
        return self::send($service, 'POST', $url, $body, $token, $timeout, $passRefusal);
    }

    private static function send(string $service, string $method, string $url, array $data, ?string $token, int $timeout, bool $passRefusal): Response
    {
        $request = Http::acceptJson()->timeout($timeout)->connectTimeout(min($timeout, 2));

        if ($token) {
            $request = $request->withToken($token);
        }

        if ($requestId = self::requestId()) {
            $request = $request->withHeaders(['X-Request-Id' => $requestId]);
        }

        try {
            $response = $method === 'POST' ? $request->asJson()->post($url, $data) : $request->get($url, $data);
        } catch (ConnectionException $e) {
            Log::warning("{$service} unreachable: {$url}", ['error' => $e->getMessage()]);

            throw new ApiException(503, 'UPSTREAM_UNAVAILABLE', "Layanan {$service} tidak dapat dihubungi");
        }

        if ($response->serverError()) {
            Log::warning("{$service} answered {$response->status()}: {$url}");

            throw new ApiException(503, 'UPSTREAM_UNAVAILABLE', "Layanan {$service} sedang bermasalah");
        }

        if (! $passRefusal && in_array($response->status(), [401, 403], true)) {
            Log::warning("{$service} refused E-5's credential ({$response->status()}): {$url}");

            throw new ApiException(503, 'UPSTREAM_UNAVAILABLE', "Layanan {$service} menolak kredensial E-5");
        }

        return $response;
    }

    /** The id AssignRequestId gave the request being served; null in console or before the middleware. */
    private static function requestId(): ?string
    {
        if (! app()->bound('request')) {
            return null;
        }

        $requestId = app('request')->attributes->get('requestId');

        return is_string($requestId) && $requestId !== '' ? $requestId : null;
    }
}
