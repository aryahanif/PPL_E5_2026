<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** Audit trail (m9-be-02). Append-only: write it through App\Services\AuditRecorder. */
class AuditEvent extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = [
        'occurred_at', 'actor_account_id', 'actor_role', 'action', 'entity_type', 'entity_id',
        'project_id', 'before', 'after', 'result', 'reason', 'request_id', 'app_version',
    ];

    protected function casts(): array
    {
        return [
            'before' => 'array',
            'after' => 'array',
            'occurred_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Audit events are immutable: block any update or delete through the model.
        $immutable = fn () => throw new LogicException('Audit event tidak boleh diubah atau dihapus');

        static::updating($immutable);
        static::deleting($immutable);
    }
}
