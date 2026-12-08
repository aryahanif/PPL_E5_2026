<?php

namespace Tests\Feature;

use App\Services\ProjectIndicatorCalculator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProjectIndicatorSourcesTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const PROJECT_ID =
        '019a0000-d101-7000-8000-000000000014';

    private const ACCOUNT_ID =
        '019a0000-f101-7000-8000-000000000007';

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-09-20 09:00:00');

        config([
            'e5.modes.f1' => 'mock',
            'e5.modes.d1' => 'mock',
            'e5.modes.e3' => 'live',
            'e5.modes.e4' => 'live',
            'e5.live.e3.base_url' => 'http://e3.test/api/v1',
            'e5.live.e4.base_url' => 'http://e4.test/api/v1',
        ]);

        Http::preventStrayRequests();
    }

    private function e3Url(): string
    {
        return 'http://e3.test/api/v1/projects/'
            . self::PROJECT_ID
            . '/planning-references';
    }

    private function e4Url(): string
    {
        return 'http://e4.test/api/v1/projects/'
            . self::PROJECT_ID
            . '/deliverable-progress';
    }

    private function baselineResponse(float $progress = 45): array
    {
        return [
            'projectId' => self::PROJECT_ID,
            'baselineId' => null,
            'baselineVersion' => null,
            'baselineItems' => [],
            'targetProgress' => [
                [
                    'date' => '2026-09-20',
                    'progress' => $progress,
                ],
            ],
        ];
    }

    private function progressResponse(
        float $progress = 48,
        int $totalTasks = 5,
    ): array {
        return [
            'data' => [
                'projectId' => self::PROJECT_ID,
                'totalTasks' => $totalTasks,
                'progressPercentage' => $progress,
            ],
        ];
    }

    private function fakeSources(
        float $progress = 48,
        int $totalTasks = 5,
        float $target = 45,
    ): void {
        Http::fake([
            $this->e3Url() => Http::response(
                $this->baselineResponse($target)
            ),
            $this->e4Url() => Http::response(
                $this->progressResponse($progress, $totalTasks)
            ),
        ]);
    }

    private function indicator()
    {
        return $this
            ->withToken('mock-' . self::ACCOUNT_ID)
            ->getJson(
                '/api/v1/projects/'
                . self::PROJECT_ID
                . '/indicator'
            );
    }

    public function test_both_live_sources_are_reported(): void
    {
        $this->fakeSources();

        $this->indicator()
            ->assertOk()
            ->assertJsonPath('targetProgress', 45)
            ->assertJsonPath('actualProgress', 48)
            ->assertJsonPath('indicator', 'ON_TRACK')
            ->assertJsonPath('sources.target.service', 'E-3')
            ->assertJsonPath('sources.target.mode', 'live')
            ->assertJsonPath(
                'sources.target.fetchedAt',
                '2026-09-20T09:00:00Z'
            )
            ->assertJsonPath('sources.actual.service', 'E-4')
            ->assertJsonPath('sources.actual.mode', 'live')
            ->assertJsonPath(
                'sources.actual.fetchedAt',
                '2026-09-20T09:00:00Z'
            );

        Http::assertSentCount(2);
    }

    public function test_live_target_and_mock_actual(): void
    {
        config(['e5.modes.e4' => 'mock']);

        $this->fakeSources(target: 52);

        $this->indicator()
            ->assertOk()
            ->assertJsonPath('targetProgress', 52)
            ->assertJsonPath('actualProgress', 48)
            ->assertJsonPath('sources.target.mode', 'live')
            ->assertJsonPath('sources.actual.mode', 'mock');

        Http::assertSentCount(1);
    }

    public function test_mock_target_and_live_actual(): void
    {
        config(['e5.modes.e3' => 'mock']);

        $this->fakeSources(progress: 39);

        $this->indicator()
            ->assertOk()
            ->assertJsonPath('targetProgress', 45)
            ->assertJsonPath('actualProgress', 39)
            ->assertJsonPath('sources.target.mode', 'mock')
            ->assertJsonPath('sources.actual.mode', 'live');

        Http::assertSentCount(1);
    }

    public function test_zero_progress_is_not_null(): void
    {
        $this->fakeSources(0, 5);

        $this->indicator()
            ->assertOk()
            ->assertJsonPath('actualProgress', 0)
            ->assertJsonPath('indicator', 'DELAYED')
            ->assertJsonPath('sources.actual.mode', 'live')
            ->assertJsonPath(
                'sources.actual.fetchedAt',
                '2026-09-20T09:00:00Z'
            );
    }

    public function test_no_tasks_keeps_null_progress(): void
    {
        $this->fakeSources(0, 0);

        $this->indicator()
            ->assertOk()
            ->assertJsonPath('actualProgress', null)
            ->assertJsonPath('indicator', null)
            ->assertJsonPath('sources.actual.service', 'E-4')
            ->assertJsonPath('sources.actual.mode', 'live')
            ->assertJsonPath(
                'sources.actual.fetchedAt',
                '2026-09-20T09:00:00Z'
            );
    }

    public static function upstreamFailureStatuses(): array
    {
        return [
            'unauthorized' => [401],
            'forbidden' => [403],
            'server error' => [500],
        ];
    }

    #[DataProvider('upstreamFailureStatuses')]
    public function test_e3_failure_does_not_return_partial_indicator(
        int $status,
    ): void {
        Http::fake([
            $this->e3Url() => Http::response([], $status),
        ]);

        $response = $this->indicator();

        $response
            ->assertStatus(503)
            ->assertJsonPath('code', 'UPSTREAM_UNAVAILABLE')
            ->assertJsonMissingPath('sources')
            ->assertJsonMissingPath('indicator')
            ->assertJsonMissingPath('targetProgress')
            ->assertJsonMissingPath('actualProgress');

        $this->assertStringContainsString(
            'E-3',
            $response->json('message')
        );

        Http::assertSentCount(1);
    }

    #[DataProvider('upstreamFailureStatuses')]
    public function test_e4_failure_does_not_return_partial_indicator(
        int $status,
    ): void {
        Http::fake([
            $this->e3Url() => Http::response(
                $this->baselineResponse()
            ),
            $this->e4Url() => Http::response([], $status),
        ]);

        $response = $this->indicator();

        $response
            ->assertStatus(503)
            ->assertJsonPath('code', 'UPSTREAM_UNAVAILABLE')
            ->assertJsonMissingPath('sources')
            ->assertJsonMissingPath('indicator')
            ->assertJsonMissingPath('targetProgress')
            ->assertJsonMissingPath('actualProgress');

        $this->assertStringContainsString(
            'E-4',
            $response->json('message')
        );

        Http::assertSentCount(2);
    }

    public function test_each_source_has_its_own_reading_time(): void
    {
        Http::fake([
            $this->e3Url() => function () {
                $this->travelTo('2026-09-20 09:00:01');

                return Http::response(
                    $this->baselineResponse()
                );
            },
            $this->e4Url() => function () {
                $this->travelTo('2026-09-20 09:00:03');

                return Http::response(
                    $this->progressResponse()
                );
            },
        ]);

        $this->indicator()
            ->assertOk()
            ->assertJsonPath(
                'sources.target.fetchedAt',
                '2026-09-20T09:00:01Z'
            )
            ->assertJsonPath(
                'sources.actual.fetchedAt',
                '2026-09-20T09:00:03Z'
            );
    }

    public function test_memoized_target_reports_current_reading_time(): void
    {
        $this->fakeSources();

        $calculator = app(ProjectIndicatorCalculator::class);

        $first = $calculator->forProject(self::PROJECT_ID);

        $this->assertSame(
            '2026-09-20T09:00:00Z',
            $first->sources['target']['fetchedAt']
        );

        Http::assertSentCount(2);

        $this->travelTo('2026-09-20 09:00:05');

        $second = $calculator->forProject(self::PROJECT_ID);

        $this->assertSame(
            '2026-09-20T09:00:05Z',
            $second->sources['target']['fetchedAt']
        );

        $this->assertSame(
            'live',
            $second->sources['target']['mode']
        );

        $this->assertSame(
            $first->targetProgress,
            $second->targetProgress
        );

        Http::assertSentCount(3);
    }
}