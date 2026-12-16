<?php

namespace Tests\Feature;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\Support\LiveIntegration;
use Tests\TestCase;

/** Screen 1 with F-1 live: POST /login against F-1's POST /auth/login (demo server shape). */
class WebLoginTest extends TestCase
{
    use LiveIntegration;
    use RefreshDatabase;

    protected $seed = true;

    private const PASSWORD = 'Rahasia#2026';

    protected function setUp(): void
    {
        parent::setUp();

        $this->useLiveIdentity();
        $this->fakeF1Login();
    }

    /** F-1 demo server: username or email + password; locked/inactive are 403 before a token is issued. */
    private function fakeF1Login(?\Closure $login = null): void
    {
        $accounts = $this->f1Accounts();

        $this->fakeHttp([
            'f1.test/auth/login' => $login ?? function (Request $request) use ($accounts) {
                $id = 'acc-'.explode('@', (string) $request['emailOrUsername'])[0];
                $account = $accounts[$id] ?? null;

                if (! $account || $request['password'] !== self::PASSWORD) {
                    return Http::response(['code' => 'INVALID_CREDENTIALS', 'message' => 'Email/username atau password salah.'], 401);
                }

                if ($account['status'] === 'locked') {
                    return Http::response(['code' => 'ACCOUNT_LOCKED', 'message' => 'Akun terkunci, coba lagi nanti.'], 403);
                }

                if ($account['status'] === 'inactive') {
                    return Http::response(['code' => 'ACCOUNT_INACTIVE', 'message' => 'Akun nonaktif, hubungi admin.'], 403);
                }

                return Http::response([
                    'accessToken' => $this->jwt(['accountId' => $id, 'roleCode' => $account['roleCode']]),
                    'tokenType' => 'Bearer',
                    'expiresIn' => 3600,
                    'account' => ['accountId' => $id, 'name' => $account['name'], 'roleCode' => $account['roleCode']],
                    'accountId' => $id,
                    'roleCode' => $account['roleCode'],
                ]);
            },
            'f1.test/identity/accounts/*' => $this->f1Stub($accounts),
        ]);
    }

    private function login(string $user, string $password = self::PASSWORD)
    {
        return $this->post('/login', ['emailOrUsername' => $user, 'password' => $password]);
    }

    public function test_login_page_is_shown_in_live_mode(): void
    {
        $this->get('/login')->assertOk()
            ->assertSee('Email atau username')
            ->assertSee('Password')
            ->assertSee('Masuk memakai akun F-1')
            ->assertSee('name="_token"', false);
    }

    public function test_pm_logs_in_and_lands_on_projects(): void
    {
        $this->login('pm')->assertRedirect('/projects')->assertSessionHas('accountId', 'acc-pm')->assertSessionHas('f1Token');

        $this->get('/projects')->assertOk()->assertSee('Rina PM');
    }

    public function test_tl_logs_in_with_email(): void
    {
        $this->login('tl@nimbus.test')->assertRedirect('/projects')->assertSessionHas('accountId', 'acc-tl');
    }

    public function test_tw_logs_in(): void
    {
        $this->login('tw')->assertRedirect('/projects')->assertSessionHas('accountId', 'acc-tw');
    }

    public function test_login_sends_the_credentials_and_request_id_to_f1(): void
    {
        $this->login('pm')->assertRedirect('/projects');

        Http::assertSent(fn ($r) => $r->url() === 'http://f1.test/auth/login' && $r->method() === 'POST'
            && $r['emailOrUsername'] === 'pm' && $r['password'] === self::PASSWORD
            && $r->hasHeader('X-Request-Id'));
    }

    public function test_wrong_password_returns_to_the_form_with_a_generic_message(): void
    {
        $this->from('/login')->login('pm', 'salah')
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => 'Email/username atau password salah'])
            ->assertSessionHasInput('emailOrUsername', 'pm')
            ->assertSessionMissing('accountId');

        $this->assertNull(session()->getOldInput('password'));
    }

    public function test_unknown_user_gets_the_same_generic_message(): void
    {
        $this->login('tidak-ada')->assertSessionHasErrors(['login' => 'Email/username atau password salah']);
    }

    public function test_locked_account_shows_the_message_from_f1(): void
    {
        $this->followingRedirects()->login('locked')->assertOk()
            ->assertSee('Akun terkunci, coba lagi nanti.')
            ->assertSee('value="locked"', false);

        $this->assertNull(session('f1Token'));
    }

    public function test_inactive_account_shows_the_message_from_f1(): void
    {
        $this->login('off')->assertSessionHasErrors(['login' => 'Akun nonaktif, hubungi admin.']);
    }

    public function test_a_role_e5_does_not_use_is_refused(): void
    {
        $this->login('staff')->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => 'Akun ini tidak memiliki akses ke E-5'])
            ->assertSessionMissing('accountId');
    }

    public function test_empty_fields_are_rejected_without_calling_f1(): void
    {
        $this->post('/login', ['emailOrUsername' => '', 'password' => ''])
            ->assertSessionHasErrors(['emailOrUsername' => 'Email atau username wajib diisi', 'password' => 'Password wajib diisi']);

        Http::assertNothingSent();
    }

    public function test_f1_down_is_not_a_500(): void
    {
        $this->fakeF1Login(fn () => throw new ConnectionException('Connection refused'));

        $this->login('pm')->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => 'Layanan F-1 tidak tersedia, coba lagi nanti']);
    }

    public function test_f1_5xx_is_not_a_500(): void
    {
        $this->fakeF1Login(fn () => Http::response(['code' => 'INTERNAL_ERROR', 'message' => 'x'], 500));

        $this->login('pm')->assertRedirect('/login')
            ->assertSessionHasErrors(['login' => 'Layanan F-1 tidak tersedia, coba lagi nanti']);
    }

    public function test_a_token_signed_with_another_secret_is_refused(): void
    {
        $this->fakeF1Login(fn () => Http::response(['accessToken' => $this->jwt(secret: 'another-secret-another-secret-12345'), 'tokenType' => 'Bearer', 'expiresIn' => 3600]));

        $this->login('pm')->assertSessionHasErrors(['login' => 'Layanan F-1 tidak tersedia, coba lagi nanti'])
            ->assertSessionMissing('accountId');
    }

    public function test_the_password_and_token_are_never_logged(): void
    {
        Log::spy();
        $this->fakeF1Login(fn () => throw new ConnectionException('Connection refused'));

        $this->login('pm')->assertSessionHasErrors('login');

        Log::shouldHaveReceived('warning')->withArgs(fn ($message, $context = []) => ! str_contains(json_encode([$message, $context]), self::PASSWORD));
    }

    public function test_an_expired_token_in_the_session_sends_the_user_to_login(): void
    {
        $this->withSession(['accountId' => 'acc-pm', 'f1Token' => $this->jwt(['exp' => time() - 10])])
            ->get('/projects')->assertRedirect('/login');
    }

    public function test_a_session_without_an_f1_token_sends_the_user_to_login(): void
    {
        $this->withSession(['accountId' => 'acc-pm'])->get('/projects')->assertRedirect('/login');
    }

    public function test_a_deactivated_account_is_logged_out_on_the_next_page(): void
    {
        // The token is still valid, but F-1 now says the account is inactive.
        $this->withSession(['accountId' => 'acc-off', 'f1Token' => $this->jwt(['accountId' => 'acc-off'])])
            ->get('/projects')->assertRedirect('/login');
    }

    public function test_pages_forward_the_session_token_to_f1(): void
    {
        $token = $this->jwt(['accountId' => 'acc-tw']);

        $this->withSession(['accountId' => 'acc-tw', 'f1Token' => $token])->get('/projects')->assertOk()->assertSee('Tia TW');

        Http::assertSent(fn ($r) => str_contains($r->url(), 'f1.test/identity/accounts/acc-tw') && $r->header('Authorization') === ["Bearer {$token}"]);
    }

    public function test_login_attempts_are_limited_to_five_a_minute(): void
    {
        foreach (range(1, 5) as $_) {
            $this->login('pm', 'salah')->assertSessionHasErrors(['login' => 'Email/username atau password salah']);
        }

        $this->login('pm', 'salah')->assertRedirect('/login')
            ->assertSessionHasErrors(['login']);
        $this->assertStringStartsWith('Terlalu banyak percobaan masuk', session('errors')->first('login'));

        Http::assertSentCount(5);
    }

    public function test_logout_ends_the_session_and_returns_to_login(): void
    {
        $this->withSession(['accountId' => 'acc-pm', 'f1Token' => $this->jwt()])
            ->post('/logout')->assertRedirect('/login')->assertSessionMissing('f1Token');
    }

    public function test_dev_login_stays_closed_in_live_mode(): void
    {
        $this->get('/dev-login')->assertNotFound();
        $this->post('/dev-login', ['accountId' => 'acc-pm'])->assertNotFound();
    }

    public function test_mock_mode_is_unchanged(): void
    {
        config(['e5.modes.f1' => 'mock']);
        $this->resetAdapters();

        $this->get('/login')->assertRedirect('/dev-login');
        $this->post('/login', ['emailOrUsername' => 'pm', 'password' => self::PASSWORD])->assertRedirect('/dev-login');
        $this->get('/projects')->assertRedirect('/dev-login');
        $this->get('/dev-login')->assertOk();

        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007'])->assertRedirect('/projects');
        $this->get('/projects')->assertOk();
        $this->post('/logout')->assertRedirect('/dev-login');

        Http::assertNothingSent();
    }
}
