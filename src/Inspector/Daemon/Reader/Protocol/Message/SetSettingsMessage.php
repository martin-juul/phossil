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

namespace Phossil\Inspector\Daemon\Reader\Protocol\Message;

use Phossil\Inspector\Settings\GetTraceSettings\GetTraceSettings;
use Phossil\Inspector\Settings\OutputSettings\OutputSettings;
use Phossil\Inspector\Settings\TraceLoopSettings\TraceLoopSettings;

final class SetSettingsMessage
{
    public function __construct(
        public TraceLoopSettings $trace_loop_settings,
        public GetTraceSettings $get_trace_settings,
        public ?OutputSettings $output_settings = null,
    ) {
    }
}
