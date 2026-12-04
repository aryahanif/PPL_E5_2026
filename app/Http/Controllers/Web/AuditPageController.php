<?php

namespace App\Http\Controllers\Web;

use App\Contracts\IdentityProvider;
use App\Http\Controllers\Controller;
use App\Models\AuditEvent;
use App\Models\ChangeRequest;
use App\Models\Mom;
use App\Services\ProjectGuard;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class AuditPageController extends Controller
{
    private const ENTITY_TYPES = [
        'MOM' => 'MoM',
        'CHANGE_REQUEST' => 'Change Request',
    ];

    public function __construct(
        private ProjectGuard $projects,
        private IdentityProvider $identity,
    ) {}

    /** GET /projects/{projectId}/audit */
    public function index(Request $request, string $projectId)
    {
        $project = $this->projects->forMember($projectId, $request->user());
        Gate::authorize('viewAny', AuditEvent::class);

        $filters = $request->validate([
            'entityType' => ['nullable', Rule::in(array_keys(self::ENTITY_TYPES))],
            'entityId' => ['nullable', 'uuid'],
        ]);

        $query = AuditEvent::query()->where('project_id', $project->projectId);

        if (! empty($filters['entityType'])) {
            $query->where('entity_type', $filters['entityType']);
        }

        if (! empty($filters['entityId'])) {
            $query->where('entity_id', $filters['entityId']);
        }

        $events = $query->orderByDesc('occurred_at')
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();
        $pageEvents = $events->getCollection();

        $moms = Mom::query()
            ->with('meeting')
            ->whereHas('meeting', fn ($query) => $query->where('project_id', $project->projectId))
            ->whereIn('id', $pageEvents->where('entity_type', Mom::HISTORY_TYPE)->pluck('entity_id')->unique())
            ->get()
            ->keyBy('id');
        $changeRequests = ChangeRequest::query()
            ->where('project_id', $project->projectId)
            ->whereIn('id', $pageEvents->where('entity_type', ChangeRequest::HISTORY_TYPE)->pluck('entity_id')->unique())
            ->get(['id', 'change_description'])
            ->keyBy('id');

        return view('audit.index', [
            'project' => $project,
            'events' => $events,
            'people' => collect($this->identity->all())->keyBy('accountId'),
            'moms' => $moms,
            'changeRequests' => $changeRequests,
            'entityTypes' => self::ENTITY_TYPES,
            'entityType' => $filters['entityType'] ?? '',
            'entityId' => $filters['entityId'] ?? null,
        ]);
    }
}
