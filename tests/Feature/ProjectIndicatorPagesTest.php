<?php

namespace Tests\Feature;

use App\Exceptions\ApiException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** BL-12 on the project table and the project detail: the PM sees the indicator, other roles do not. */
class ProjectIndicatorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const ON_TRACK = '/projects/019a0000-d101-7000-8000-000000000014';

    private const DELAYED = '/projects/019a0000-d101-7000-8000-000000000016';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-09-20 09:00:00');
    }

    public function test_pm_sees_indicator_in_the_table_and_its_sources_on_the_detail_page(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects')->assertOk()
            ->assertSeeInOrder(['Proyek Contoh Sistem Informasi', 'ON_TRACK', 'Proyek Contoh Terlambat', 'DELAYED']);

        $this->get(self::ON_TRACK)->assertOk()
            ->assertSee('Target: E-3 (mock)')
            ->assertSee('Progres: E-4 (mock)')
            ->assertSee('diperbarui 20 Sep 2026 16:00 WIB')
            ->assertSeeInOrder(['ON_TRACK', 'progres 48% dari target 45%']);

        $this->get(self::DELAYED)->assertOk()
            ->assertSeeInOrder(['DELAYED', 'progres 40% dari target 60%']);
    }

    public function test_live_source_and_mock_source_are_labeled_on_the_detail_page(): void
    {
        config([
            'e5.modes.e3' => 'live',
            'e5.live.e3.base_url' => 'http://e3.test/api/v1',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'e3.test/api/v1/projects/*/planning-references' => Http::response([
                'projectId' => '019a0000-d101-7000-8000-000000000014',
                'baselineId' => null,
                'baselineVersion' => null,
                'baselineItems' => [],
                'targetProgress' => [['date' => '2026-09-20', 'progress' => 45]],
            ]),
        ]);

        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get(self::ON_TRACK)->assertOk()
            ->assertSee('Target: E-3 (live)')
            ->assertSee('Progres: E-4 (mock)')
            ->assertSee('diperbarui 20 Sep 2026 16:00 WIB');
    }

    public function test_e3_unavailable_marks_indicator_incomplete_without_status_result(): void
    {
        config([
            'e5.modes.e3' => 'live',
            'e5.live.e3.base_url' => 'http://e3.test/api/v1',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'e3.test/api/v1/projects/*/planning-references' => Http::response([], 503),
        ]);

        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects')->assertOk()
            ->assertSee('Belum lengkap')
            ->assertDontSee('ON_TRACK')
            ->assertDontSee('DELAYED');

        $this->get(self::ON_TRACK)->assertOk()
            ->assertSee('Target E-3 tidak tersedia (503)')
            ->assertSee('Belum lengkap')
            ->assertDontSee('ON_TRACK')
            ->assertDontSee('DELAYED');
    }

    public function test_e4_unavailable_marks_indicator_incomplete_without_status_result(): void
    {
        config([
            'e5.modes.e4' => 'live',
            'e5.live.e4.base_url' => 'http://e4.test/api/v1',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'e4.test/api/v1/projects/*/deliverable-progress' => Http::response([], 503),
        ]);

        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects')->assertOk()
            ->assertSee('Belum lengkap')
            ->assertDontSee('ON_TRACK')
            ->assertDontSee('DELAYED');

        $this->get(self::ON_TRACK)->assertOk()
            ->assertSee('Progres E-4 tidak tersedia (503)')
            ->assertSee('Belum lengkap')
            ->assertDontSee('ON_TRACK')
            ->assertDontSee('DELAYED');
    }

    public function test_web_503_page_shows_failed_service_and_request_id(): void
    {
        Route::get('/test-upstream-unavailable', function () {
            throw new ApiException(503, 'UPSTREAM_UNAVAILABLE', 'Layanan D-1 tidak dapat dihubungi');
        });

        $response = $this->get('/test-upstream-unavailable');
        $requestId = $response->headers->get('X-Request-ID');

        $response->assertStatus(503)
            ->assertSee('Status HTTP 503')
            ->assertSee('Layanan D-1 tidak dapat dihubungi')
            ->assertSee('Request ID')
            ->assertSee($requestId);

        $this->assertNotEmpty($requestId);
    }

    public function test_tl_does_not_see_the_indicator(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000042']);

        $this->get('/projects')->assertOk()
            ->assertSee('Proyek Contoh Terlambat')
            ->assertDontSee('DELAYED')
            ->assertDontSee('ON_TRACK');

        $this->get(self::DELAYED)->assertOk()
            ->assertDontSee('Indikator')
            ->assertDontSee('DELAYED');
    }

    public function test_tw_does_not_see_the_indicator(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000091']);

        $this->get('/projects')->assertOk()
            ->assertSee('Proyek Contoh Terlambat')
            ->assertDontSee('DELAYED')
            ->assertDontSee('ON_TRACK');

        $this->get(self::DELAYED)->assertOk()
            ->assertDontSee('Indikator')
            ->assertDontSee('DELAYED');
    }
}
