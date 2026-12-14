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

namespace Phossil\Inspector\Watch\Daemon\Protocol\Message;

use Phossil\Inspector\Settings\GetTraceSettings\GetTraceSettings;
use Phossil\Inspector\Settings\TraceLoopSettings\TraceLoopSettings;
use Phossil\Inspector\Settings\WatchSettings\WatchSettings;

final class WatchSettingsMessage
{
    public function __construct(
        public readonly WatchSettings $watch_settings,
        public readonly TraceLoopSettings $trace_loop_settings,
        public readonly GetTraceSettings $get_trace_settings,
    ) {
    }
}
