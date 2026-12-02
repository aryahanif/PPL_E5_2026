<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** Schema "AuditEvent" in openapi.yaml. */
class AuditEventResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'eventId' => $this->id,
            'occurredAt' => $this->occurred_at->toIso8601ZuluString(),
            'actorAccountId' => $this->actor_account_id,
            'actorRole' => $this->actor_role,
            'action' => $this->action,
            'entityType' => $this->entity_type,
            'entityId' => $this->entity_id,
            'projectId' => $this->project_id,
            'before' => $this->before === null ? null : (object) $this->before,
            'after' => $this->after === null ? null : (object) $this->after,
            'result' => $this->result,
            'reason' => $this->reason,
            'requestId' => $this->request_id,
            'appVersion' => $this->app_version,
        ];
    }
}
