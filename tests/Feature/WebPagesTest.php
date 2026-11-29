<?php

namespace Tests\Feature;

use App\Exceptions\ApiException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Blade screens 1-3: dev login, projects, meetings list. */
class WebPagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_guest_is_sent_to_dev_login(): void
    {
        $this->get('/projects')->assertRedirect('/dev-login');

        $this->get('/dev-login')->assertOk()->assertSee('acc-pm-0007')->assertSee('acc-tw-0092');
    }

    public function test_dev_login_then_projects_and_meetings_pages(): void
    {
        $this->post('/dev-login', ['accountId' => 'acc-tw-0091'])->assertRedirect('/projects');

        $this->get('/projects')->assertOk()
            ->assertSee('Proyek Contoh Sistem Informasi')
            ->assertSee('E5 '.config('e5.version'))
            ->assertSee('D-1 mock')
            ->assertSee('F-1 mock')
            ->assertSee('E-3 mock')
            ->assertSee('E-4 mock')
            ->assertDontSee('Proyek Contoh Nonaktif');

        $this->get('/projects/PRJ-2026-014/meetings')->assertOk()
            ->assertSeeInOrder(['Weekly Meeting Minggu 4', 'Weekly Meeting Minggu 3', 'Weekly Meeting Minggu 2'])
            ->assertSee('FINAL');
    }

    public function test_dev_login_rejects_unknown_account(): void
    {
        $this->post('/dev-login', ['accountId' => 'acc-unknown'])->assertStatus(422);
    }

    public function test_meetings_page_for_non_member_is_403(): void
    {
        $this->post('/dev-login', ['accountId' => 'acc-tw-0092']);

        $response = $this->get('/projects/PRJ-2026-014/meetings');

        $response->assertForbidden()
            ->assertSee('403')
            ->assertSee('Request ID')
            ->assertSee($response->headers->get('X-Request-ID'));
    }

    public function test_web_error_pages_show_status_message_and_request_id(): void
    {
        Route::get('/test-errors/{status}', function (int $status) {
            abort($status);
        });
        Route::get('/test-conflict', function () {
            throw new ApiException(409, 'TEST_CONFLICT', 'Konflik pengujian.');
        });

        foreach ([400, 403, 404, 500] as $status) {
            $this->assertErrorPage($this->get("/test-errors/{$status}"), $status);
        }

        $conflict = $this->get('/test-conflict');
        $this->assertErrorPage($conflict, 409);
        $conflict->assertSee('Konflik pengujian.');
    }

    private function assertErrorPage(TestResponse $response, int $status): void
    {
        $requestId = $response->headers->get('X-Request-ID');

        $response->assertStatus($status)
            ->assertSee("Status HTTP {$status}")
            ->assertSee('Request ID')
            ->assertSee($requestId);

        $this->assertNotEmpty($requestId);
    }
}
