<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class AssignRequestId
{
    public function handle(Request $request, Closure $next): Response
    {
        $incomingRequestId = $request->header('X-Request-Id');

        $requestId = is_string($incomingRequestId)
            && Str::isUuid($incomingRequestId)
                ? $incomingRequestId
                : (string) Str::uuid();

        $request->attributes->set('requestId', $requestId);

        Log::withContext([
            'requestId' => $requestId,
        ]);

        $response = $next($request);

        $response->headers->set('X-Request-Id', $requestId);
        $response->headers->set(
            'X-E5-Version',
            (string) config('app.version', 'dev')
        );

        return $response;
    }
}
