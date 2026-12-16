<?php

namespace App\Integrations\Http;

use App\Data\Account;
use Illuminate\Http\Request;

/**
 * Authentication against the real F-1 with an F-1 JWT: from "Authorization: Bearer <F-1 JWT>" (API)
 * or from the session after the web login (pages, see F1LoginController).
 * 1. verify the signature and expiry locally (shared secret), 2. read accountId from the claims,
 * 3. ask F-1 who that is NOW, so a deactivated account or a changed role takes effect before the
 * token expires. The role comes from F-1's answer, not from the token.
 */
class BearerTokenAuthenticator
{
    public function __construct(
        private Hs256Verifier $verifier,
        private HttpIdentityProvider $identity,
    ) {}

    public function authenticate(Request $request): ?Account
    {
        return $this->authenticateToken((string) $request->bearerToken());
    }

    public function authenticateToken(string $token): ?Account
    {
        $claims = $token === '' ? null : $this->verifier->verify($token);
        $accountId = $claims['accountId'] ?? null;

        if (! is_string($accountId) || $accountId === '') {
            return null;
        }

        return $this->identity->resolve($accountId, $token);
    }
}
