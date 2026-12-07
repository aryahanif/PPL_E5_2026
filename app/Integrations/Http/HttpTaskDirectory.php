<?php

namespace App\Integrations\Http;

use App\Contracts\TaskDirectory;
use App\Data\Task;
use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Client\Response;

/**
 * Real E-4 client for project tasks and deliverable progress.
 * API-K04-01 and API-K04-02, E-4 contract v1.5.
 */
class HttpTaskDirectory implements TaskDirectory
{
    private const PAGE_SIZE = 100;

    private const MAX_PAGES = 20;

    /** @var array<string, list<Task>> */
    private array $taskMemo = [];

    /**
     * @param Closure(): ?string $currentToken
     */
    public function __construct(
        private string $baseUrl,
        private int $timeout,
        private Closure $currentToken,
    ) {}

    public function find(string $projectId, string $taskId): ?Task
    {
        foreach ($this->forProject($projectId) as $task) {
            if ($task->taskId === $taskId) {
                return $task;
            }
        }

        return null;
    }

    public function actualProgress(string $projectId): ?float
    {
        $response = $this->get(
            '/projects/'.rawurlencode($projectId).'/deliverable-progress'
        );

        if (in_array($response->status(), [400, 404], true)) {
            return null;
        }

        $data = $response->json('data');

        if (! $response->successful()
            || ! is_array($data)
            || ($data['projectId'] ?? null) !== $projectId
            || ! is_int($data['totalTasks'] ?? null)
            || $data['totalTasks'] < 0
            || (! is_int($data['progressPercentage'] ?? null)
                && ! is_float($data['progressPercentage'] ?? null))
            || $data['progressPercentage'] < 0
            || $data['progressPercentage'] > 100) {
            throw new ApiException(
                503,
                'UPSTREAM_INVALID_RESPONSE',
                'Jawaban E-4 tidak sesuai kontrak'
            );
        }

        if ($data['totalTasks'] === 0) {
            return null;
        }

        return (float) $data['progressPercentage'];
    }

    /** @return list<Task> */
    public function forProject(string $projectId): array
    {
        if (array_key_exists($projectId, $this->taskMemo)) {
            return $this->taskMemo[$projectId];
        }

        $tasks = [];

        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $response = $this->get(
                '/projects/'.rawurlencode($projectId).'/tasks',
                ['page' => $page, 'limit' => self::PAGE_SIZE],
            );

            if (in_array($response->status(), [400, 404], true)
                && $page === 1) {
                return $this->taskMemo[$projectId] = [];
            }

            $body = $response->json();
            $rows = $body['data'] ?? null;
            $meta = $body['meta'] ?? null;

            if (! $response->successful()
                || ! is_array($rows)
                || ! array_is_list($rows)
                || ! is_array($meta)
                || ($meta['projectId'] ?? null) !== $projectId
                || ($meta['page'] ?? null) !== $page
                || ! is_int($meta['total'] ?? null)
                || $meta['total'] < 0
                || ! is_int($meta['limit'] ?? null)
                || $meta['limit'] < 1
                || $meta['limit'] > self::PAGE_SIZE
                || count($rows) !== min(
                    $meta['limit'],
                    max(0, $meta['total'] - (($page - 1) * $meta['limit']))
                )) {
                throw new ApiException(
                    503,
                    'UPSTREAM_INVALID_RESPONSE',
                    'Jawaban E-4 tidak sesuai kontrak'
                );
            }

            foreach ($rows as $row) {
                if (! is_array($row)
                    || ($row['projectId'] ?? null) !== $projectId) {
                    throw new ApiException(
                        503,
                        'UPSTREAM_INVALID_RESPONSE',
                        'Jawaban E-4 tidak sesuai kontrak'
                    );
                }

                if (($row['status'] ?? null) === 'CANCELLED') {
                    continue;
                }

                $tasks[] = $this->toTask($row);
            }

            if ($page * $meta['limit'] >= $meta['total']) {
                return $this->taskMemo[$projectId] = $tasks;
            }
        }

        throw new ApiException(
            503,
            'UPSTREAM_INVALID_RESPONSE',
            'Daftar tugas E-4 melebihi batas pagination'
        );
    }

    /** @param array<string, mixed> $row */
    private function toTask(array $row): Task
    {
        if (! is_string($row['taskId'] ?? null)
            || $row['taskId'] === ''
            || ! is_string($row['title'] ?? null)
            || ! in_array(
                $row['status'] ?? null,
                ['TODO', 'IN_PROGRESS', 'IN_REVIEW', 'DONE'],
                true
            )
            || (! is_int($row['estimatedManHours'] ?? null)
                && ! is_float($row['estimatedManHours'] ?? null))
            || $row['estimatedManHours'] < 0) {
            throw new ApiException(
                503,
                'UPSTREAM_INVALID_RESPONSE',
                'Jawaban E-4 tidak sesuai kontrak'
            );
        }

        return new Task(
            $row['taskId'],
            $row['projectId'],
            $row['title'],
            (float) $row['estimatedManHours'],
            $row['status'] === 'DONE' ? 100.0 : 0.0,
        );
    }

    private function get(string $path, array $query = []): Response
    {
        return UpstreamCall::get(
            'E-4',
            rtrim($this->baseUrl, '/').$path,
            $query,
            ($this->currentToken)() ?: null,
            $this->timeout,
        );
    }
}