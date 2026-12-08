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
        return $this->calculate($projectId, $on, false);
    }

    public function forProjectForDisplay(string $projectId, ?CarbonInterface $on = null): IndicatorReading
    {
        return $this->calculate($projectId, $on, true);
    }

    private function calculate(string $projectId, ?CarbonInterface $on, bool $captureUnavailableSources): IndicatorReading
    {
        $on ??= Carbon::today(config('e5.display_timezone'));
        $tolerance = (float) config('e5.indicator.tolerance');

        $read = function (callable $fetch) use ($captureUnavailableSources): array {
            try {
                $value = $fetch();
                $error = null;
            } catch (ApiException $exception) {
                if (! $captureUnavailableSources || $exception->status !== 503) {
                    throw $exception;
                }

                $value = null;
                $error = ['status' => $exception->status];
            }

            return [$value, now('UTC')->toIso8601ZuluString(), $error];
        };

        [$target, $targetFetchedAt, $targetError] = $read(
            fn () => $this->baselines->targetProgress($projectId, $on)
        );
        [$actual, $actualFetchedAt, $actualError] = $read(
            fn () => $this->tasks->actualProgress($projectId)
        );

        $sources = [
            'target' => [
                'service' => 'E-3',
                'mode' => config('e5.modes.e3'),
                'fetchedAt' => $targetFetchedAt,
            ],
            'actual' => [
                'service' => 'E-4',
                'mode' => config('e5.modes.e4'),
                'fetchedAt' => $actualFetchedAt,
            ],
        ];
        if ($targetError !== null) {
            $sources['target']['error'] = $targetError;
        }
        if ($actualError !== null) {
            $sources['actual']['error'] = $actualError;
        }

        $indicator = null;

        if ($targetError === null && $actualError === null && $target !== null && $actual !== null) {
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
            $sources,
        );
    }
}
