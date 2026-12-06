<?php

namespace Tests\Feature;

use App\Contracts\BaselineDirectory;
use App\Contracts\TaskDirectory;
use App\Data\BaselineItem;
use App\Data\Task;
use App\Exceptions\ApiException;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** BL-12 on the projects page (screen 2): the PM sees the indicator, other roles do not. */
class ProjectIndicatorPagesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(CarbonImmutable::parse('2026-09-20 09:00:00', 'Asia/Jakarta'));
    }

    public function test_pm_sees_indicator_on_each_project_card(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects')->assertOk()
            ->assertSee('Indikator:', false)
            ->assertSee('Target: E-3 (mock) · diperbarui 20 Sep 2026 09:00 WIB', false)
            ->assertSee('Progres: E-4 (mock) · diperbarui 20 Sep 2026 09:00 WIB', false)
            ->assertSeeInOrder(['Proyek Contoh Sistem Informasi', 'ON_TRACK', 'Target: E-3 (mock)', '45%', 'Progres: E-4 (mock)', '48%'])
            ->assertSeeInOrder(['Proyek Contoh Terlambat', 'DELAYED', 'Target: E-3 (mock)', '60%', 'Progres: E-4 (mock)', '40%']);
    }

    public function test_indicator_shows_the_configured_live_and_mock_modes(): void
    {
        config(['e5.modes.e3' => 'live']);
        $this->useBaselineSource(45.0);
        $this->useTaskSource(48.0);
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects')->assertOk()
            ->assertSee('Target: E-3 (live) · diperbarui 20 Sep 2026 09:00 WIB', false)
            ->assertSee('Progres: E-4 (mock) · diperbarui 20 Sep 2026 09:00 WIB', false);
    }

    public function test_failed_e4_shows_incomplete_instead_of_an_indicator_status(): void
    {
        $this->useBaselineSource(45.0);
        $this->useTaskSource(null, unavailable: true);
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects')->assertOk()
            ->assertSee('Progres E-4 tidak tersedia (503)', false)
            ->assertSee('Belum lengkap')
            ->assertDontSee('ON_TRACK')
            ->assertDontSee('DELAYED');
    }

    public function test_failed_e3_shows_incomplete_instead_of_an_indicator_status(): void
    {
        $this->useBaselineSource(null, unavailable: true);
        $this->useTaskSource(48.0);
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000007']);

        $this->get('/projects')->assertOk()
            ->assertSee('Target E-3 tidak tersedia (503)', false)
            ->assertSee('Belum lengkap')
            ->assertDontSee('ON_TRACK')
            ->assertDontSee('DELAYED');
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

    private function useBaselineSource(?float $target, bool $unavailable = false): void
    {
        $this->app->instance(BaselineDirectory::class, new class($target, $unavailable) implements BaselineDirectory
        {
            public function __construct(private ?float $target, private bool $unavailable) {}

            public function find(string $projectId, string $baselineItemId): ?BaselineItem
            {
                return null;
            }

            public function forProject(string $projectId): array
            {
                return [];
            }

            public function targetProgress(string $projectId, CarbonInterface $date): ?float
            {
                if ($this->unavailable) {
                    throw new ApiException(503, 'UPSTREAM_UNAVAILABLE', 'Layanan E-3 sedang bermasalah');
                }

                return $this->target;
            }
        });
    }

    private function useTaskSource(?float $actual, bool $unavailable = false): void
    {
        $this->app->instance(TaskDirectory::class, new class($actual, $unavailable) implements TaskDirectory
        {
            public function __construct(private ?float $actual, private bool $unavailable) {}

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
                if ($this->unavailable) {
                    throw new ApiException(503, 'UPSTREAM_UNAVAILABLE', 'Layanan E-4 sedang bermasalah');
                }

                return $this->actual;
            }
        });
    }

    public function test_tw_does_not_see_the_indicator(): void
    {
        $this->post('/dev-login', ['accountId' => '019a0000-f101-7000-8000-000000000091']);

        $this->get('/projects')->assertOk()->assertDontSee('Indikator:', false);
    }
}
