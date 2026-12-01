<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListAuditEventsRequest;
use App\Http\Resources\AuditEventResource;
use App\Models\AuditEvent;
use App\Services\ProjectGuard;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Gate;

class AuditEventController extends Controller
{
    public function __construct(
        private ProjectGuard $projects,
    ) {}

    /** GET /api/v1/projects/{projectId}/audit-events  (operationId: listAuditEvents) */
    public function index(ListAuditEventsRequest $request, string $projectId)
    {
        $this->projects->forMember($projectId, $request->user());
        Gate::authorize('viewAny', AuditEvent::class);

        $query = AuditEvent::query()
            ->where('project_id', $projectId);

        if ($request->validated('entityType') !== null) {
            $query->where('entity_type', $request->validated('entityType'));
        }

        if ($request->validated('entityId') !== null) {
            $query->where('entity_id', $request->validated('entityId'));
        }

        if ($request->validated('periodStart') !== null) {
            $startUtc = CarbonImmutable::createFromFormat(
                '!Y-m-d',
                $request->validated('periodStart'),
                'Asia/Jakarta',
            )->utc();

            $query->where('occurred_at', '>=', $startUtc);
        }

        if ($request->validated('periodEnd') !== null) {
            $endUtc = CarbonImmutable::createFromFormat(
                '!Y-m-d',
                $request->validated('periodEnd'),
                'Asia/Jakarta',
            )->setTime(23, 59, 59)->utc();

            $query->where('occurred_at', '<=', $endUtc);
        }

        $events = $query->orderBy('occurred_at', 'asc')->get();

        return AuditEventResource::collection($events);
    }
}
