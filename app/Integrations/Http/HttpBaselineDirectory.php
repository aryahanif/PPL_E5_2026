<?php

namespace App\Integrations\Http;

use App\Contracts\BaselineDirectory;
use App\Data\BaselineItem;
use App\Exceptions\ApiException;
use Carbon\CarbonInterface;
use Closure;
use Illuminate\Http\Client\Response;

/**
 * Real E-3 client: GET /projects/{projectId}/planning-references (operationId getPlanningReferences),
 * E-3 contract v0.4.1 / v0.5.0.
 *
 * - Used fields: projectId, baselineId, baselineVersion, baselineItems (baselineItemId, name, type)
 *   and targetProgress (date, progress). approvedAt and planId are ignored.
 * - BaselineItem.type is SCOPE, DELIVERABLE or TIMELINE (E-3 builds the items from its scope,
 *   deliverable and timeline matrix when a baseline is approved). Any other type is a 503
 *   UPSTREAM_INVALID_RESPONSE. The item type is not matched against a CR's changeType.
 * - One call per project per request (memo); the adapter is bound scoped, so the memo dies with the request.
 * - Credential: E3_TOKEN if configured, otherwise the F-1 token of the user being served. A refused
 *   credential (401/403) is a 503 UPSTREAM_UNAVAILABLE (UpstreamCall), never "no baseline": E-3 gives
 *   plan.read to PM and TL only.
 * - 400 INVALID_PROJECT_ID_FORMAT, 404 PROJECT_NOT_FOUND, or an answer about another project: no data.
 * - No approved baseline yet: E-3 answers 200 with nulls and empty lists, which is also no data.
 */
class HttpBaselineDirectory implements BaselineDirectory
{
    private const TYPES = ['SCOPE', 'DELIVERABLE', 'TIMELINE'];

    /** @var array<string, array{items: list<BaselineItem>, targets: list<array{date: string, progress: float}>}> */
    private array $memo = [];

    /** @param  Closure(): ?string  $currentToken  the bearer token of the request being served */
    public function __construct(
        private string $baseUrl,
        private int $timeout,
        private ?string $token,
        private Closure $currentToken,
    ) {}

    public function find(string $projectId, string $baselineItemId): ?BaselineItem
    {
        foreach ($this->forProject($projectId) as $item) {
            if ($item->baselineItemId === $baselineItemId) {
                return $item;
            }
        }

        return null;
    }

    public function forProject(string $projectId): array
    {
        return $this->references($projectId)['items'];
    }

    public function targetProgress(string $projectId, CarbonInterface $date): ?float
    {
        $day = $date->toDateString();
        $latest = null;
        $progress = null;

        // The last target dated on or before $day (same rule as the mock).
        foreach ($this->references($projectId)['targets'] as $target) {
            if ($target['date'] <= $day && ($latest === null || $target['date'] > $latest)) {
                $latest = $target['date'];
                $progress = $target['progress'];
            }
        }

        return $progress;
    }

    /** @return array{items: list<BaselineItem>, targets: list<array{date: string, progress: float}>} */
    private function references(string $projectId): array
    {
        if (array_key_exists($projectId, $this->memo)) {
            return $this->memo[$projectId];
        }

        $none = ['items' => [], 'targets' => []];
        $response = $this->get('/projects/'.rawurlencode($projectId).'/planning-references');

        // 400 INVALID_PROJECT_ID_FORMAT (not a UUID) and 404 PROJECT_NOT_FOUND
        if (in_array($response->status(), [400, 404], true)) {
            return $this->memo[$projectId] = $none;
        }

        $body = $response->json();

        if (! is_array($body) || ! is_string($body['projectId'] ?? null)) {
            $this->invalid();
        }

        // An answer about another project is not this project.
        if ($body['projectId'] !== $projectId) {
            return $this->memo[$projectId] = $none;
        }

        return $this->memo[$projectId] = [
            'items' => $this->items($body, $projectId),
            'targets' => $this->targets($body),
        ];
    }

    /**
     * @param  array<string, mixed>  $body
     * @return list<BaselineItem>
     */
    private function items(array $body, string $projectId): array
    {
        $version = $body['baselineVersion'] ?? null;
        $baselineId = $body['baselineId'] ?? null;
        $rows = $body['baselineItems'] ?? null;

        if (($version !== null && ! is_int($version)) || ($baselineId !== null && ! is_string($baselineId)) || ! is_array($rows) || ! array_is_list($rows)) {
            $this->invalid();
        }

        $items = [];

        foreach ($rows as $row) {
            if (! is_array($row)
                || ! is_string($row['baselineItemId'] ?? null) || $row['baselineItemId'] === ''
                || ! is_string($row['name'] ?? null)
                || ! in_array($row['type'] ?? null, self::TYPES, true)) {
                $this->invalid();
            }

            $items[] = new BaselineItem($row['baselineItemId'], $projectId, $row['name'], $row['type'], $version, $baselineId);
        }

        return $items;
    }

    /**
     * @param  array<string, mixed>  $body
     * @return list<array{date: string, progress: float}>
     */
    private function targets(array $body): array
    {
        $rows = $body['targetProgress'] ?? null;

        if (! is_array($rows) || ! array_is_list($rows)) {
            $this->invalid();
        }

        $targets = [];

        foreach ($rows as $row) {
            if (! is_array($row)
                || ! is_string($row['date'] ?? null) || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $row['date'])
                || (! is_int($row['progress'] ?? null) && ! is_float($row['progress'] ?? null))) {
                $this->invalid();
            }

            $targets[] = ['date' => $row['date'], 'progress' => (float) $row['progress']];
        }

        return $targets;
    }

    private function invalid(): never
    {
        throw new ApiException(503, 'UPSTREAM_INVALID_RESPONSE', 'Jawaban E-3 tidak sesuai kontrak');
    }

    /** One GET to E-3. Network failure, 5xx and a refused credential are 503 (UpstreamCall). */
    private function get(string $path): Response
    {
        $response = UpstreamCall::get('E-3', rtrim($this->baseUrl, '/').$path, [], $this->token ?: ($this->currentToken)() ?: null, $this->timeout);

        if (! $response->successful() && ! in_array($response->status(), [400, 404], true)) {
            $this->invalid();
        }

        return $response;
    }
}
