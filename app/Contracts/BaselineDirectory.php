<?php

namespace App\Contracts;

use App\Data\BaselineItem;
use Carbon\CarbonInterface;

/**
 * Baseline items and cumulative progress targets from E-3 (PRD §9).
 * E-3 publishes them per project (GET /projects/{projectId}/planning-references), so every
 * lookup names the project.
 */
interface BaselineDirectory
{
    /** A baseline item of the project's approved baseline, or null if the project has no such item. */
    public function find(string $projectId, string $baselineItemId): ?BaselineItem;

    /** @return list<BaselineItem> baseline items of the project (choices for a CR analysis) */
    public function forProject(string $projectId): array;

    /** Cumulative target progress (0-100) on $date, or null if the project has no target yet. */
    public function targetProgress(string $projectId, CarbonInterface $date): ?float;
}
