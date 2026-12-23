<?php

namespace App\Integrations\Http;

use App\Contracts\ProjectDirectory;
use App\Contracts\ProjectMemberSource;
use App\Data\Project;
use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Client\Response;

/**
 * Real D-1 client (API-K01-07 GET /projects/{projectId}, API-K01-08 GET /projects), D-1 contract v0.3.0.
 *
 * - Active: D-1's `active` flag when the answer has one (the detail endpoint does). Only when it is
 *   missing, the D-1 status is compared with the configured active statuses (default REGISTERED).
 * - Members: D-1's `memberAccountIds` when the answer has them (requested as T-D1-02, not delivered
 *   yet). Otherwise the ProjectMemberSource (interim file) is used.
 * - Credential: the detail endpoint demands a Bearer token. D1_TOKEN if configured, otherwise the
 *   F-1 token of the user being served. A refused credential (401/403) is a 503 UPSTREAM_UNAVAILABLE
 *   (UpstreamCall), never "project not found".
 * - E-5 keys all its data by D-1's UUID; anything else (400 INVALID_PROJECT_ID_FORMAT, 404, or an
 *   answer about another id) is "not found".
 * - The list endpoint returns raw rows (with indicativeValue and auditLogs). They are only used to
 *   find candidate ids and are never kept: each candidate is then read through the detail endpoint.
 */
class HttpProjectDirectory implements ProjectDirectory
{
    private const PAGE_SIZE = 100;

    private const MAX_PAGES = 20;

    /** @var array<string, ?Project> */
    private array $memo = [];

    /**
     * @param  list<string>  $activeStatuses  used for the list query, and when a row has no `active`
     * @param  Closure(): ?string  $currentToken  the bearer token of the request being served
     */
    public function __construct(
        private string $baseUrl,
        private int $timeout,
        private ?string $token,
        private array $activeStatuses,
        private ProjectMemberSource $members,
        private Closure $currentToken,
    ) {}

    public function find(string $projectId): ?Project
    {
        if (array_key_exists($projectId, $this->memo)) {
            return $this->memo[$projectId];
        }

        $response = $this->get('/projects/'.rawurlencode($projectId));

        // 400 INVALID_PROJECT_ID_FORMAT (not a UUID) and 404 PROJECT_NOT_FOUND
        if (in_array($response->status(), [400, 404], true)) {
            return $this->memo[$projectId] = null;
        }

        $row = $response->json();

        if (! is_array($row)) {
            throw new ApiException(503, 'UPSTREAM_INVALID_RESPONSE', 'Jawaban D-1 tidak sesuai kontrak');
        }

        // An answer about another project (e.g. a lookup by canonicalCode) is not this project.
        if (($row['projectId'] ?? null) !== $projectId) {
            return $this->memo[$projectId] = null;
        }

        return $this->memo[$projectId] = $this->toProject($row);
    }

    public function activeForAccount(string $accountId): array
    {
        $found = [];

        foreach ($this->activeStatuses as $status) {
            foreach ($this->candidateIds($status) as $projectId) {
                $project = $this->find($projectId);

                if ($project && $project->active && $project->hasMember($accountId)) {
                    $found[$project->projectId] = $project;
                }
            }
        }

        return array_values($found);
    }

    /**
     * D-1 has no "not active" filter, so the list is read without a status (= every project). Only
     * the account's own projects are then read one by one, not every project D-1 knows.
     */
    public function inactiveForAccount(string $accountId): array
    {
        $found = [];

        foreach ($this->candidateIds(null, $accountId) as $projectId) {
            $project = $this->find($projectId);

            if ($project && ! $project->active && $project->hasMember($accountId)) {
                $found[$project->projectId] = $project;
            }
        }

        return array_values($found);
    }

    /**
     * @param  ?string  $status  null = every status
     * @param  ?string  $memberId  keep only projects this account is a member of
     * @return list<string> Ids of the projects D-1 lists, every page.
     */
    private function candidateIds(?string $status, ?string $memberId = null): array
    {
        $ids = [];

        for ($page = 1; $page <= self::MAX_PAGES; $page++) {
            $response = $this->get('/projects', ($status === null ? [] : ['status' => $status]) + ['page' => $page, 'limit' => self::PAGE_SIZE]);
            $body = $response->json();

            if (! is_array($body) || ! array_key_exists('data', $body)) {
                throw new ApiException(503, 'UPSTREAM_INVALID_RESPONSE', 'Jawaban D-1 tidak sesuai kontrak');
            }

            foreach ($body['data'] as $row) {
                if (! is_array($row) || ! is_string($row['projectId'] ?? null)) {
                    continue;
                }

                if ($memberId === null || in_array($memberId, $this->memberIds($row, $row['projectId']), true)) {
                    $ids[] = $row['projectId'];
                }
            }

            if ($page >= (int) ($body['meta']['totalPages'] ?? 1)) {
                break;
            }
        }

        return $ids;
    }

    /** @param array<string, mixed> $row */
    private function toProject(array $row): Project
    {
        $projectId = (string) $row['projectId'];
        $status = (string) ($row['status'] ?? '');

        $active = is_bool($row['active'] ?? null)
            ? $row['active']
            : in_array($status, $this->activeStatuses, true);

        return new Project(
            $projectId,
            (string) ($row['projectName'] ?? $projectId),
            $active,
            $this->memberIds($row, $projectId),
            $status,
        );
    }

    /**
     * @param  array<string, mixed>  $row
     * @return list<string>
     */
    private function memberIds(array $row, string $projectId): array
    {
        $ids = $row['memberAccountIds'] ?? null;

        if (is_array($ids) && array_is_list($ids) && ! array_filter($ids, fn ($id) => ! is_string($id) || $id === '')) {
            return $ids;
        }

        return $this->members->memberAccountIds($projectId);
    }

    /** One GET to D-1. Network failure, 5xx and a refused credential are 503 (UpstreamCall). */
    private function get(string $path, array $query = []): Response
    {
        $response = UpstreamCall::get('D-1', rtrim($this->baseUrl, '/').$path, $query, $this->token ?: ($this->currentToken)() ?: null, $this->timeout);

        if (! $response->successful() && ! in_array($response->status(), [400, 404], true)) {
            throw new ApiException(503, 'UPSTREAM_INVALID_RESPONSE', 'Jawaban D-1 tidak sesuai kontrak');
        }

        return $response;
    }
}
