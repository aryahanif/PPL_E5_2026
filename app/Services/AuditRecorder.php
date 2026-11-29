<?php

namespace App\Services;

use App\Data\Account;
use App\Models\AuditEvent;
use Illuminate\Database\Eloquent\Model;

/**
 * Writes one row to audit_events (m9-be-02). Call it inside the same DB
 * transaction as the change it describes, so a failed write rolls the change back.
 * Pass only relevant, non-sensitive fields in $before / $after (no tokens or passwords).
 */
class AuditRecorder
{
    public function record(
        string $action,
        Model $entity,
        string $projectId,
        Account $by,
        array $before,
        array $after,
        ?string $reason = null,
    ): AuditEvent {
        return AuditEvent::create([
            'occurred_at' => now('UTC'),
            'actor_account_id' => $by->accountId,
            'actor_role' => $by->role->value,
            'action' => $action,
            'entity_type' => $entity::HISTORY_TYPE,
            'entity_id' => $entity->getKey(),
            'project_id' => $projectId,
            'before' => $before,
            'after' => $after,
            'result' => 'SUCCESS',
            'reason' => $reason,
            'request_id' => $this->requestId(),
            'app_version' => config('app.version'),
        ]);
    }

    /** Set by App\Http\Middleware\AssignRequestId; null outside an HTTP request. */
    private function requestId(): ?string
    {
        if (! app()->bound('request')) {
            return null;
        }

        $id = request()->attributes->get('requestId');

        return is_string($id) ? $id : null;
    }
}
