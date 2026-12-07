<?php

namespace Tests\Feature;

use App\Contracts\TaskDirectory;
use App\Exceptions\ApiException;
use App\Integrations\Http\HttpTaskDirectory;
use App\Models\ChangeRequest;
use App\Models\StatusHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class HttpTaskDirectoryTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private const PROJECT_ID = '01924b1e-7f32-7a81-9b12-45e8a1234567';

    private const BASE_URL = 'http://e4.test/api/v1';

    private const CR_PROJECT_ID = '019a0000-d101-7000-8000-000000000014';

    private const PENDING_CR = '019a0000-6666-7666-8666-000000000002';

    private const TL_ACCOUNT = '019a0000-f101-7000-8000-000000000042';

    private const BASELINE_ITEM = '019a0000-e301-7000-8000-000000014001';

    private const CR_TASK_ID = '019a0000-e401-7000-8000-000000014001';

    private function directory(): HttpTaskDirectory
    {
        return new HttpTaskDirectory(
            self::BASE_URL,
            3,
            fn () => 'f1-user-token',
        );
    }

    private function progressUrl(): string
    {
        return self::BASE_URL.'/projects/'.self::PROJECT_ID.'/deliverable-progress';
    }

    private function tasksUrl(): string
    {
        return self::BASE_URL.'/projects/'.self::PROJECT_ID.'/tasks';
    }

    private function progressResponse(int $totalTasks, float $progress): array
    {
        return [
            'status' => 'success',
            'message' => 'Progres berhasil diambil',
            'data' => [
                'projectId' => self::PROJECT_ID,
                'totalTasks' => $totalTasks,
                'progressPercentage' => $progress,
            ],
        ];
    }

    private function task(
        string $taskId,
        string $status,
        float $hours,
    ): array {
        return [
            'taskId' => $taskId,
            'projectId' => self::PROJECT_ID,
            'title' => 'Task '.$taskId,
            'estimatedManHours' => $hours,
            'status' => $status,
        ];
    }

    private function tasksResponse(
        array $tasks,
        int $total,
        int $page = 1,
        int $limit = 100,
    ): array {
        return [
            'status' => 'success',
            'message' => 'Daftar tugas proyek berhasil diambil.',
            'data' => $tasks,
            'meta' => [
                'projectId' => self::PROJECT_ID,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
            ],
        ];
    }

    private function thrown(callable $call): ApiException
    {
        try {
            $call();
        } catch (ApiException $e) {
            return $e;
        }

        $this->fail('Expected ApiException');
    }

    private function crTasksUrl(): string
    {
        return self::BASE_URL.'/projects/'.self::CR_PROJECT_ID.'/tasks';
    }

    private function fakeCrTasks(
        string $taskStatus,
        int $httpStatus = 200,
    ): void {
        config([
            'e5.modes.f1' => 'mock',
            'e5.modes.d1' => 'mock',
            'e5.modes.e3' => 'mock',
            'e5.modes.e4' => 'live',
            'e5.live.e4.base_url' => self::BASE_URL,
        ]);

        $this->app->forgetInstance(TaskDirectory::class);

        $task = $this->task(
            self::CR_TASK_ID,
            $taskStatus,
            10.0,
        );

        $task['projectId'] = self::CR_PROJECT_ID;

        $response = $this->tasksResponse([$task], 1);
        $response['meta']['projectId'] = self::CR_PROJECT_ID;

        Http::preventStrayRequests();

        Http::fake([
            $this->crTasksUrl().'*' => Http::response(
                $httpStatus === 200 ? $response : [],
                $httpStatus,
            ),
        ]);
    }

    private function patchCrAnalysis()
    {
        return $this->withToken('mock-'.self::TL_ACCOUNT)
            ->patchJson(
                '/api/v1/change-requests/'.self::PENDING_CR.'/analysis',
                [
                    'impact' => 'Dampak terhadap tugas proyek',
                    'baselineItemId' => self::BASELINE_ITEM,
                    'affectedTaskIds' => [self::CR_TASK_ID],
                ],
            );
    }

    public function test_actual_progress_reads_the_data_wrapper(): void
    {
        Http::fake([
            $this->progressUrl() => Http::response(
                $this->progressResponse(2, 25.0)
            ),
        ]);

        $this->assertSame(
            25.0,
            $this->directory()->actualProgress(self::PROJECT_ID)
        );
    }

    public function test_zero_progress_with_existing_tasks_is_zero(): void
    {
        Http::fake([
            $this->progressUrl() => Http::response(
                $this->progressResponse(2, 0.0)
            ),
        ]);

        $this->assertSame(
            0.0,
            $this->directory()->actualProgress(self::PROJECT_ID)
        );
    }

    public function test_project_without_tasks_has_null_progress(): void
    {
        Http::fake([
            $this->progressUrl() => Http::response(
                $this->progressResponse(0, 0.0)
            ),
        ]);

        $this->assertNull(
            $this->directory()->actualProgress(self::PROJECT_ID)
        );
    }

    public function test_project_tasks_are_mapped_and_cancelled_tasks_are_excluded(): void
    {
        Http::fake([
            $this->tasksUrl().'*' => Http::response(
                $this->tasksResponse([
                    $this->task('task-1', 'DONE', 10.0),
                    $this->task('task-2', 'IN_PROGRESS', 30.0),
                    $this->task('task-3', 'CANCELLED', 100.0),
                ], 3)
            ),
        ]);

        $tasks = $this->directory()->forProject(self::PROJECT_ID);

        $this->assertCount(2, $tasks);

        $this->assertSame('task-1', $tasks[0]->taskId);
        $this->assertSame(self::PROJECT_ID, $tasks[0]->projectId);
        $this->assertSame('Task task-1', $tasks[0]->title);
        $this->assertSame(10.0, $tasks[0]->weight);
        $this->assertSame(100.0, $tasks[0]->progress);

        $this->assertSame('task-2', $tasks[1]->taskId);
        $this->assertSame(30.0, $tasks[1]->weight);
        $this->assertSame(0.0, $tasks[1]->progress);
    }

    public function test_find_returns_null_for_an_unknown_task(): void
    {
        Http::fake([
            $this->tasksUrl().'*' => Http::response(
                $this->tasksResponse([
                    $this->task('task-1', 'DONE', 10.0),
                ], 1)
            ),
        ]);

        $this->assertNull(
            $this->directory()->find(self::PROJECT_ID, 'unknown-task')
        );

        Http::assertSentCount(1);
    }

    public function test_find_returns_null_for_a_cancelled_task(): void
    {
        Http::fake([
            $this->tasksUrl().'*' => Http::response(
                $this->tasksResponse([
                    $this->task('task-1', 'CANCELLED', 10.0),
                ], 1)
            ),
        ]);

        $this->assertNull(
            $this->directory()->find(self::PROJECT_ID, 'task-1')
        );

        Http::assertSentCount(1);
    }

    public function test_find_returns_a_task_from_the_project(): void
    {
        Http::fake([
            $this->tasksUrl().'*' => Http::response(
                $this->tasksResponse([
                    $this->task('task-1', 'DONE', 10.0),
                    $this->task('task-2', 'IN_PROGRESS', 30.0),
                ], 2)
            ),
        ]);

        $directory = $this->directory();

        $task = $directory->find(self::PROJECT_ID, 'task-1');

        $this->assertSame('task-1', $task->taskId);
        $this->assertSame(self::PROJECT_ID, $task->projectId);

        $secondTask = $directory->find(self::PROJECT_ID, 'task-2');

        $this->assertSame('task-2', $secondTask->taskId);

        Http::assertSentCount(1);
    }

    public function test_empty_project_tasks_returns_an_empty_array(): void
    {
        Http::fake([
            $this->tasksUrl().'*' => Http::response(
                $this->tasksResponse([], 0)
            ),
        ]);

        $this->assertSame(
            [],
            $this->directory()->forProject(self::PROJECT_ID)
        );
    }

    public function test_every_page_of_project_tasks_is_read(): void
    {
        $firstPage = [];

        for ($i = 1; $i <= 100; $i++) {
            $firstPage[] = $this->task(
                'task-'.$i,
                'CANCELLED',
                10.0,
            );
        }

        Http::fake([
            $this->tasksUrl().'*' => Http::sequence()
                ->push($this->tasksResponse(
                    $firstPage,
                    101,
                    1,
                    100,
                ))
                ->push($this->tasksResponse([
                    $this->task('task-101', 'DONE', 20.0),
                ], 101, 2, 100)),
        ]);

        $tasks = $this->directory()->forProject(self::PROJECT_ID);

        $this->assertCount(1, $tasks);
        $this->assertSame('task-101', $tasks[0]->taskId);

        Http::assertSentCount(2);

        Http::assertSent(
            fn (Request $request) =>
                (int) $request['page'] === 1
                && (int) $request['limit'] === 100
        );

        Http::assertSent(
            fn (Request $request) =>
                (int) $request['page'] === 2
                && (int) $request['limit'] === 100
        );
    }

    public function test_the_callers_token_is_forwarded_to_e4(): void
    {
        Http::fake([
            $this->progressUrl() => Http::response(
                $this->progressResponse(2, 25.0)
            ),
            $this->tasksUrl().'*' => Http::response(
                $this->tasksResponse([], 0)
            ),
        ]);

        $directory = $this->directory();

        $directory->actualProgress(self::PROJECT_ID);
        $directory->forProject(self::PROJECT_ID);

        Http::assertSentCount(2);

        Http::assertNotSent(
            fn (Request $request) =>
                $request->header('Authorization') !== ['Bearer f1-user-token']
        );
    }

    public function test_live_adapter_uses_config_and_the_callers_token(): void
    {
        config([
            'e5.modes.e4' => 'live',
            'e5.live.e4.base_url' => self::BASE_URL,
            'e5.live.timeout' => 3,
        ]);

        $this->app->forgetInstance(TaskDirectory::class);

        $this->app['request']->headers->set(
            'Authorization',
            'Bearer f1-user-token'
        );

        Http::fake([
            $this->progressUrl() => Http::response(
                $this->progressResponse(2, 25.0)
            ),
        ]);

        $directory = $this->app->make(TaskDirectory::class);

        $this->assertInstanceOf(HttpTaskDirectory::class, $directory);

        $this->assertSame(
            25.0,
            $directory->actualProgress(self::PROJECT_ID)
        );

        Http::assertSentCount(1);

        Http::assertSent(
            fn (Request $request) =>
                $request->url() === $this->progressUrl()
                && $request->hasHeader(
                    'Authorization',
                    'Bearer f1-user-token'
                )
        );
    }

    public function test_live_adapter_is_scoped_to_the_request(): void
    {
        config([
            'e5.modes.e4' => 'live',
            'e5.live.e4.base_url' => self::BASE_URL,
        ]);

        $this->app->forgetInstance(TaskDirectory::class);

        $first = $this->app->make(TaskDirectory::class);
        $second = $this->app->make(TaskDirectory::class);

        $this->assertSame($first, $second);

        $this->app->forgetScopedInstances();

        $third = $this->app->make(TaskDirectory::class);

        $this->assertNotSame($first, $third);
    }

    public function test_unknown_project_returns_null_progress(): void
    {
        Http::fake([
            $this->progressUrl() => Http::response([], 404),
        ]);

        $this->assertNull(
            $this->directory()->actualProgress(self::PROJECT_ID)
        );
    }

    public function test_unknown_project_returns_an_empty_task_list(): void
    {
        Http::fake([
            $this->tasksUrl().'*' => Http::response([], 404),
        ]);

        $this->assertSame(
            [],
            $this->directory()->forProject(self::PROJECT_ID)
        );
    }

    public function test_e4_server_error_is_a_503(): void
    {
        Http::fake([
            $this->progressUrl() => Http::response([], 500),
        ]);

        $e = $this->thrown(
            fn () => $this->directory()->actualProgress(self::PROJECT_ID)
        );

        $this->assertSame(503, $e->status);
        $this->assertSame('UPSTREAM_UNAVAILABLE', $e->errorCode);
        $this->assertStringContainsString('E-4', $e->getMessage());
    }

    public function test_e4_unauthorized_is_a_503(): void
    {
        Http::fake([
            $this->progressUrl() => Http::response([], 401),
        ]);

        $e = $this->thrown(
            fn () => $this->directory()->actualProgress(self::PROJECT_ID)
        );

        $this->assertSame(503, $e->status);
        $this->assertSame('UPSTREAM_UNAVAILABLE', $e->errorCode);
        $this->assertStringContainsString('E-4', $e->getMessage());
    }

    public function test_e4_forbidden_is_a_503(): void
    {
        Http::fake([
            $this->tasksUrl().'*' => Http::response([], 403),
        ]);

        $e = $this->thrown(
            fn () => $this->directory()->forProject(self::PROJECT_ID)
        );

        $this->assertSame(503, $e->status);
        $this->assertSame('UPSTREAM_UNAVAILABLE', $e->errorCode);
        $this->assertStringContainsString('E-4', $e->getMessage());
    }

    public function test_cr_analysis_in_live_mode_accepts_an_active_task(): void
    {
        $this->fakeCrTasks('IN_PROGRESS');

        $this->patchCrAnalysis()
            ->assertOk()
            ->assertJsonPath('status', 'ANALYZED')
            ->assertJsonPath('affectedTaskIds', [self::CR_TASK_ID]);

        $cr = ChangeRequest::findOrFail(self::PENDING_CR);

        $this->assertSame('ANALYZED', $cr->status->value);
        $this->assertCount(1, $cr->affectedTasks);

        Http::assertSentCount(1);
    }

    public function test_cr_analysis_in_live_mode_rejects_a_cancelled_task(): void
    {
        $this->fakeCrTasks('CANCELLED');

        $this->patchCrAnalysis()
            ->assertStatus(400)
            ->assertJsonPath('code', 'VALIDATION_ERROR');

        $cr = ChangeRequest::findOrFail(self::PENDING_CR);

        $this->assertSame('PENDING_ANALYSIS', $cr->status->value);
        $this->assertCount(0, $cr->affectedTasks);

        Http::assertSentCount(1);
    }

    public function test_cr_analysis_when_e4_fails_does_not_save_changes(): void
    {
        $this->fakeCrTasks('DONE', 500);

        $before = ChangeRequest::findOrFail(self::PENDING_CR);

        $historyCount = StatusHistory::where(
            'entity_type',
            ChangeRequest::HISTORY_TYPE
        )->where('entity_id', self::PENDING_CR)->count();

        $this->patchCrAnalysis()
            ->assertStatus(503)
            ->assertJsonPath('code', 'UPSTREAM_UNAVAILABLE');

        $after = ChangeRequest::findOrFail(self::PENDING_CR);

        $this->assertSame(
            $before->getAttributes(),
            $after->getAttributes()
        );

        $this->assertCount(0, $after->affectedTasks);

        $this->assertSame(
            $historyCount,
            StatusHistory::where(
                'entity_type',
                ChangeRequest::HISTORY_TYPE
            )->where('entity_id', self::PENDING_CR)->count()
        );

        Http::assertSentCount(1);
    }
}
