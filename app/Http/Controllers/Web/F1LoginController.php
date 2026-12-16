<?php

namespace App\Http\Controllers\Web;

use App\Contracts\IdentityProvider;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Integrations\Http\Hs256Verifier;
use App\Integrations\Http\HttpIdentityProvider;
use App\Integrations\Http\UpstreamCall;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Screen 1 with the real F-1 (F1_MODE=live): sign in with an F-1 email/username and password.
 *
 * F-1 (API-F1-02 POST /auth/login) checks the password and issues an HS256 JWT. E-5 verifies it with
 * the shared secret, then asks F-1 who the account is now (name, role, status), exactly as for an
 * API token. The JWT is kept in the session: the 'web' guard verifies it again on every request and
 * forwards it to F-1, D-1, E-3 and E-4. In mock mode this screen is /dev-login.
 *
 * Never logged: the password and the token.
 */
class F1LoginController extends Controller
{
    private const UNAVAILABLE = 'Layanan F-1 tidak tersedia, coba lagi nanti';

    private const NO_ACCESS = 'Akun ini tidak memiliki akses ke E-5';

    public function show(Request $request)
    {
        if (! $this->live()) {
            return redirect('/dev-login');
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        if (! $this->live()) {
            return redirect('/dev-login');
        }

        $data = $request->validate([
            'emailOrUsername' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'emailOrUsername.required' => 'Email atau username wajib diisi',
            'password.required' => 'Password wajib diisi',
            '*.max' => 'Isian terlalu panjang',
            '*.string' => 'Isian tidak valid',
        ]);

        try {
            $response = UpstreamCall::post('F-1', $this->baseUrl().'/auth/login', [
                'emailOrUsername' => $data['emailOrUsername'],
                'password' => $data['password'],
            ], null, config('e5.live.timeout'), passRefusal: true);
        } catch (ApiException) {
            return $this->failed($request, self::UNAVAILABLE);
        }

        // F-1 refusing: 401 wrong email/username or password (never say which), 403 locked or inactive.
        if ($response->status() === 401 || $response->status() === 400) {
            return $this->failed($request, 'Email/username atau password salah');
        }

        if ($response->status() === 403) {
            $message = $response->json('message');

            return $this->failed($request, is_string($message) && $message !== '' ? $message : 'Akun tidak dapat dipakai untuk masuk');
        }

        $token = $response->json('accessToken');

        if (! $response->successful() || ! is_string($token) || $token === '') {
            Log::warning("F-1 login answered {$response->status()} without an access token.");

            return $this->failed($request, self::UNAVAILABLE);
        }

        $accountId = $this->verifier()->verify($token)['accountId'] ?? null;

        if (! is_string($accountId) || $accountId === '') {
            // Signature, algorithm or expiry wrong: almost always F1_JWT_SECRET differing from F-1's.
            Log::warning('F-1 issued a token E-5 cannot verify; check that F1_JWT_SECRET matches F-1.');

            return $this->failed($request, self::UNAVAILABLE);
        }

        // Who the account is now, read with the token just issued: only active PM, TL or TW (F1_ROLE_MAP).
        try {
            $account = $this->identity()->resolve($accountId, $token);
        } catch (ApiException) {
            return $this->failed($request, self::UNAVAILABLE);
        }

        if (! $account) {
            return $this->failed($request, self::NO_ACCESS);
        }

        $request->session()->regenerate();
        $request->session()->put('accountId', $account->accountId);
        $request->session()->put('f1Token', $token);

        return redirect('/projects');
    }

    /** POST /logout, both modes: end the session and go back to the login screen of the mode. */
    public function destroy(Request $request): RedirectResponse
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect($this->live() ? '/login' : '/dev-login');
    }

    private function failed(Request $request, string $message): RedirectResponse
    {
        return redirect('/login')
            ->withInput($request->only('emailOrUsername'))
            ->withErrors(['login' => $message]);
    }

    private function live(): bool
    {
        return config('e5.modes.f1') === 'live';
    }

    private function baseUrl(): string
    {
        $url = config('e5.live.f1.base_url') ?: throw new RuntimeException('F1_BASE_URL is required when the integration runs in live mode.');

        return rtrim($url, '/');
    }

    private function verifier(): Hs256Verifier
    {
        return new Hs256Verifier(config('e5.live.f1.jwt_secret') ?: throw new RuntimeException('F1_JWT_SECRET is required when the integration runs in live mode.'));
    }

    private function identity(): HttpIdentityProvider
    {
        $identity = app(IdentityProvider::class);

        return $identity instanceof HttpIdentityProvider
            ? $identity
            : throw new RuntimeException('F-1 live mode needs the HTTP identity provider.');
    }
}
