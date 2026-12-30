<?php

namespace App\Http\Controllers\Web;

use App\Contracts\IdentityProvider;
use App\Contracts\ProjectDirectory;
use App\Data\Account;
use App\Data\Project;
use App\Enums\ActionItemStatus;
use App\Enums\MeetingStatus;
use App\Enums\RiskIssueStatus;
use App\Exceptions\ApiException;
use App\Http\Controllers\Controller;
use App\Models\ActionItem;
use App\Models\ChangeRequest;
use App\Models\Meeting;
use App\Models\Mom;
use App\Models\RiskIssue;
use App\Services\ActionItemLister;
use App\Services\ProjectGuard;
use App\Services\ProjectIndicatorCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

/** Screens 2 and 3. REFERENCE PAGE: copy this pattern for other pages. */
class ProjectPageController extends Controller
{
    public function index(Request $request, ProjectDirectory $directory, IdentityProvider $identity, ProjectIndicatorCalculator $calculator)
    {
        $account = $request->user();
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : null;
        $search = is_string($request->query('q')) ? trim($request->query('q')) : '';

        $active = $directory->activeForAccount($account->accountId);

        // Inactive projects are extra information: when D-1 cannot list them the page still works.
        try {
            $inactive = $directory->inactiveForAccount($account->accountId);
            $inactiveUnavailable = false;
        } catch (ApiException) {
            $inactive = [];
            $inactiveUnavailable = true;
        }

        $matches = fn (Project $project) => $search === ''
            || Str::contains($project->name, $search, ignoreCase: true)
            || Str::contains($project->projectId, $search, ignoreCase: true);
        $active = collect($active)->filter($matches)->values();
        $inactive = collect($inactive)->filter($matches)->values();

        $items = match ($status) {
            'active' => $active,
            'inactive' => $inactive,
            default => $active->concat($inactive),
        };

        // Members per project, so each row can show its team (names from F-1).
        $members = $items->mapWithKeys(fn (Project $project) => [
            $project->projectId => collect($project->memberAccountIds)
                ->map(fn ($id) => $identity->find($id))
                ->filter()
                ->values(),
        ]);

        $nextMeetings = Meeting::query()
            ->whereIn('project_id', $items->pluck('projectId'))
            ->where('status', MeetingStatus::SCHEDULED)
            ->where('scheduled_at', '>', now())
            ->orderBy('scheduled_at')
            ->get()
            ->groupBy('project_id')
            ->map->first();

        $indicators = $items
            ->filter(fn (Project $project) => $this->showsIndicator($account, $project))
            ->mapWithKeys(fn (Project $project) => [$project->projectId => $calculator->forProjectForDisplay($project->projectId)]);

        return view('projects.index', [
            'items' => $items,
            'counts' => ['' => $active->count() + $inactive->count(), 'active' => $active->count(), 'inactive' => $inactive->count()],
            'status' => $status,
            'search' => $search,
            'inactiveUnavailable' => $inactiveUnavailable,
            'members' => $members,
            'nextMeetings' => $nextMeetings,
            'indicators' => $indicators,
        ]);
    }

    /** Project detail. Inactive projects can be viewed too, but only their D-1 data. */
    public function show(Request $request, ProjectGuard $guard, IdentityProvider $identity, ProjectIndicatorCalculator $calculator, ActionItemLister $actionItems, string $projectId)
    {
        $account = $request->user();

        try {
            $project = $guard->forMember($projectId, $account);
        } catch (ApiException $e) {
            throw $e->status === 404 ? new ApiException(404, $e->errorCode, 'Proyek tidak ditemukan') : $e;
        }

        return view('projects.show', [
            'project' => $project,
            // accountId => Account, or null when F-1 has no usable account for it.
            'members' => collect($project->memberAccountIds)->mapWithKeys(fn ($id) => [$id => $identity->find($id)]),
            'summary' => $project->active ? $this->summary($project, $account, $actionItems) : null,
            'reading' => $this->showsIndicator($account, $project) ? $calculator->forProjectForDisplay($projectId) : null,
        ]);
    }

    public function meetings(Request $request, ProjectGuard $guard, IdentityProvider $identity, string $projectId)
    {
        $project = $guard->forMember($projectId, $request->user());
        $status = MeetingStatus::tryFrom((string) $request->query('status'));

        $all = Meeting::query()
            ->with(['participants', 'mom'])
            ->where('project_id', $projectId)
            ->orderByDesc('scheduled_at')
            ->get();

        $meetings = $status ? $all->where('status', $status)->values() : $all;
        $counts = $all->countBy(fn ($meeting) => $meeting->status->value);
        $people = collect($identity->all())->keyBy('accountId');

        return view('meetings.index', compact('project', 'meetings', 'counts', 'status', 'people'));
    }

    /** BL-12: the safe/late indicator is for the PM only (ProjectPolicy::viewIndicator), on active projects. */
    private function showsIndicator(Account $account, Project $project): bool
    {
        return $project->active && Gate::forUser($account)->allows('viewIndicator', $project);
    }

    /** @return array<string, mixed> The numbers of "Ringkasan pengawasan". */
    private function summary(Project $project, Account $account, ActionItemLister $actionItems): array
    {
        $projectId = $project->projectId;
        $meetings = Meeting::where('project_id', $projectId)->orderBy('scheduled_at')->get();

        // Same reach as the action item list: FINAL MoMs only, and a TW only sees own items.
        $openItems = $actionItems->query($account, [$projectId])->where('status', '!=', ActionItemStatus::DONE)->get();

        return [
            'meetings' => $meetings->count(),
            'nextMeeting' => $meetings->first(fn ($meeting) => $meeting->status === MeetingStatus::SCHEDULED && $meeting->scheduled_at->isFuture()),
            'moms' => Mom::whereHas('meeting', fn ($q) => $q->where('project_id', $projectId))->get()->countBy(fn ($mom) => $mom->status->value),
            'openRisks' => RiskIssue::where('project_id', $projectId)->where('status', '!=', RiskIssueStatus::CLOSED)->count(),
            'changeRequests' => ChangeRequest::where('project_id', $projectId)->get()->countBy(fn ($item) => $item->status->value),
            'openItems' => $openItems->count(),
            'overdueItems' => $openItems->filter->isOverdue()->count(),
            'ownItemsOnly' => Gate::forUser($account)->denies('viewAll', ActionItem::class),
        ];
    }
}
