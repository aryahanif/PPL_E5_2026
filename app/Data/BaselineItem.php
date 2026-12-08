<?php

namespace App\Data;

/**
 * A baseline item (scope, deliverable or timeline) owned by E-3. E-5 never stores it; it only reads it.
 * $baselineId and $baselineVersion name the approved baseline the item belongs to (null when
 * E-3 does not say), so a CR analysis can record which version it was made against.
 */
final class BaselineItem
{
    /** @param 'SCOPE'|'DELIVERABLE'|'TIMELINE' $type */
    public function __construct(
        public readonly string $baselineItemId,
        public readonly string $projectId,
        public readonly string $name,
        public readonly string $type,
        public readonly ?int $baselineVersion = null,
        public readonly ?string $baselineId = null,
    ) {}
}
