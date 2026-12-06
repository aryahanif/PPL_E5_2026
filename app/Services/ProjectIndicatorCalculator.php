<?php

namespace App\Services;

use App\Contracts\BaselineDirectory;
use App\Contracts\TaskDirectory;
use App\Data\IndicatorReading;
use App\Enums\ProjectIndicator;
use App\Exceptions\ApiException;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;

/**
 * BL-12: ON_TRACK / DELAYED indicator. Nothing is stored (Skema Data Awal §catatan indikator).
 *
 * Rule (assumption until Q-10 is answered): DELAYED when actual progress (E-4, weighted
 * average) is lower than target progress (E-3, cumulative on today's date in WIB) by more
 * than `e5.indicator.tolerance` percentage points. Otherwise ON_TRACK.
 * No target yet or no tasks yet: the indicator is null, never guessed.
 */
class ProjectIndicatorCalculator
{
    public function __construct(
        private BaselineDirectory $baselines,
        private TaskDirectory $tasks,
    ) {}

    public function forProject(string $projectId, ?CarbonInterface $on = null): IndicatorReading
    {
        $on ??= Carbon::today(config('e5.display_timezone'));
        $tolerance = (float) config('e5.indicator.tolerance');

        $target = null;
        $targetUpdatedAt = null;
        $targetUnavailableStatus = null;

        try {
            $target = $this->baselines->targetProgress($projectId, $on);
            $targetUpdatedAt = Carbon::now(config('e5.display_timezone'));
        } catch (ApiException $exception) {
            if ($exception->status !== 503) {
                throw $exception;
            }

            $targetUnavailableStatus = $exception->status;
        }

        $actual = null;
        $actualUpdatedAt = null;
        $actualUnavailableStatus = null;

        try {
            $actual = $this->tasks->actualProgress($projectId);
            $actualUpdatedAt = Carbon::now(config('e5.display_timezone'));
        } catch (ApiException $exception) {
            if ($exception->status !== 503) {
                throw $exception;
            }

            $actualUnavailableStatus = $exception->status;
        }

        $indicator = null;

        if ($targetUnavailableStatus === null && $actualUnavailableStatus === null && $target !== null && $actual !== null) {
            $indicator = $actual < $target - $tolerance
                ? ProjectIndicator::DELAYED
                : ProjectIndicator::ON_TRACK;
        }

        return new IndicatorReading(
            $projectId,
            $indicator,
            $target === null ? null : round($target, 1),
            $actual === null ? null : round($actual, 1),
            $tolerance,
            $on->toDateString(),
            config('e5.modes.e3'),
            config('e5.modes.e4'),
            $targetUpdatedAt,
            $actualUpdatedAt,
            $targetUnavailableStatus,
            $actualUnavailableStatus,
        );
    }
}
