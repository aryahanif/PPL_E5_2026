<?php

namespace Tests\Feature;

use App\Contracts\BaselineDirectory;
use App\Contracts\TaskDirectory;
use App\Data\BaselineItem;
use App\Data\Task;
use App\Exceptions\ApiException;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/** BL-12 on the projects page (screen 2): the PM sees the indicator, other roles do not. */
class ProjectIndicatorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-09-20 09:00:00');
    }

    public function test_pm_sees_indicator_on_each_project_card(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects')->assertOk()
            ->assertSee('Indikator:', false)
            ->assertSee('Target: E-3 (mock)')
            ->assertSee('Progres: E-4 (mock)')
            ->assertSeeInOrder(['Proyek Contoh Sistem Informasi', 'ON_TRACK', 'progres 48% dari target 45%'])
            ->assertSeeInOrder(['Proyek Contoh Terlambat', 'DELAYED', 'progres 40% dari target 60%']);
    }

    public function test_indicator_shows_mode_and_update_time_for_each_source(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects')->assertOk()
            ->assertSee('Target: E-3 (mock)')
            ->assertSee('Progres: E-4 (mock)')
            ->assertSee('diperbarui 20 Sep 2026 16:00 WIB');
    }

    public function test_indicator_shows_live_mode_for_each_source(): void
    {
        config(['e5.modes.e3' => 'live', 'e5.modes.e4' => 'live']);
        $this->useIndicatorDirectories();
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects')->assertOk()
            ->assertSee('Target: E-3 (live)')
            ->assertSee('Progres: E-4 (live)')
            ->assertSee('diperbarui 20 Sep 2026 16:00 WIB');
    }

    public function test_unavailable_e4_displays_incomplete_indicator_without_a_status_result(): void
    {
        $this->app->instance(TaskDirectory::class, new class implements TaskDirectory
        {
            public function find(string $taskId): ?Task
            {
                return null;
            }

            public function forProject(string $projectId): array
            {
                return [];
            }

            public function actualProgress(string $projectId): ?float
            {
                throw new ApiException(503, 'UPSTREAM_UNAVAILABLE', 'Layanan E-4 sedang bermasalah');
            }
        });
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects')->assertOk()
            ->assertSee('Belum lengkap')
            ->assertSee('Progres E-4 tidak tersedia (503)')
            ->assertDontSee('ON_TRACK')
            ->assertDontSee('DELAYED');
    }

    public function test_web_503_page_identifies_failed_service_and_request_id(): void
    {
        Route::get('/test-upstream-error/{service}', function (string $service) {
            throw new ApiException(503, 'UPSTREAM_UNAVAILABLE', "Layanan {$service} sedang bermasalah");
        });

        foreach (['D-1', 'E-3', 'E-4', 'F-1'] as $service) {
            $response = $this->get("/test-upstream-error/{$service}");
            $requestId = $response->headers->get('X-Request-ID');

            $response->assertStatus(503)
                ->assertSee('Status HTTP 503')
                ->assertSee("Layanan yang gagal: {$service}")
                ->assertSee('Request ID')
                ->assertSee($requestId);

            $this->assertNotEmpty($requestId);
        }
    }

    public function test_tl_does_not_see_the_indicator(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000042']);

        $this->get('/projects')->assertOk()
            ->assertSee('Proyek Contoh Terlambat')
            ->assertDontSee('Indikator:', false)
            ->assertDontSee('DELAYED')
            ->assertDontSee('ON_TRACK');
    }

    public function test_tw_does_not_see_the_indicator(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000091']);

        $this->get('/projects')->assertOk()->assertDontSee('Indikator:', false);
    }

    private function useIndicatorDirectories(): void
    {
        $this->app->instance(BaselineDirectory::class, new class implements BaselineDirectory
        {
            public function find(string $baselineItemId): ?BaselineItem
            {
                return null;
            }

            public function forProject(string $projectId): array
            {
                return [];
            }

            public function targetProgress(string $projectId, CarbonInterface $date): ?float
            {
                return 45.0;
            }
        });

        $this->app->instance(TaskDirectory::class, new class implements TaskDirectory
        {
            public function find(string $taskId): ?Task
            {
                return null;
            }

            public function forProject(string $projectId): array
            {
                return [];
            }

            public function actualProgress(string $projectId): ?float
            {
                return 48.0;
            }
        });
    }
}
