<?php

/**
 * This file is part of the phossil/phossil package.
 *
 * (c) sji <sji@sj-i.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Phossil\Inspector\Watch;

use Phossil\Inspector\Settings\WatchSettings\WatchSettings;
use Phossil\Inspector\Watch\Trigger\CpuUsageTrigger;
use Phossil\Inspector\Watch\Trigger\FunctionDetectionTrigger;
use Phossil\Inspector\Watch\Trigger\MemoryGrowthRateTrigger;
use Phossil\Inspector\Watch\Trigger\MemoryUsageTrigger;
use Phossil\Inspector\Watch\Trigger\MemoryPeakTrigger;
use Phossil\Inspector\Watch\Trigger\RssUsageTrigger;
use Phossil\Inspector\Watch\Trigger\TraceDepthTrigger;
use Phossil\Inspector\Watch\Trigger\TriggerInterface;
use Phossil\Inspector\Watch\Trigger\VariableValueTrigger;

final class TriggerFactory
{
    /**
     * @return list<TriggerInterface>
     */
    public function build(WatchSettings $settings): array
    {
        $triggers = [];

        // Tier 1 triggers
        if ($settings->memory_usage_bytes !== null) {
            $triggers[] = new MemoryUsageTrigger(
                $settings->memory_usage_bytes,
            );
        }
        if ($settings->memory_growth_rate !== null) {
            [$bytes, $seconds] = MemoryGrowthRateTrigger::parseRate(
                $settings->memory_growth_rate,
            );
            $triggers[] = new MemoryGrowthRateTrigger($bytes, $seconds);
        }
        if ($settings->memory_peak_watch) {
            $triggers[] = new MemoryPeakTrigger();
        }
        if ($settings->rss_usage_bytes !== null) {
            $triggers[] = new RssUsageTrigger(
                $settings->rss_usage_bytes,
            );
        }
        if ($settings->cpu_usage_percent !== null) {
            $triggers[] = new CpuUsageTrigger(
                enter_percent: $settings->cpu_usage_percent,
                exit_percent: $settings->cpu_usage_exit_percent ?? $settings->cpu_usage_percent,
                sustain_seconds: $settings->cpu_sustain_seconds,
            );
        }

        // Tier 2 triggers
        if ($settings->watch_function !== null) {
            $triggers[] = new FunctionDetectionTrigger(
                $settings->watch_function,
            );
        }
        if ($settings->trace_depth_limit !== null) {
            $triggers[] = new TraceDepthTrigger(
                $settings->trace_depth_limit,
            );
        }

        // Tier 3 triggers
        foreach ($settings->watch_var as $expr) {
            $triggers[] = new VariableValueTrigger($expr);
        }

        return $triggers;
    }
}
