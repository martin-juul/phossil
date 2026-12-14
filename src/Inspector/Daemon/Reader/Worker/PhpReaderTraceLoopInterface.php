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

namespace Phossil\Inspector\Daemon\Reader\Worker;

use Generator;
use Phossil\Inspector\Daemon\Dispatcher\TargetProcessDescriptor;
use Phossil\Inspector\Daemon\Reader\Protocol\Message\TraceMessage;
use Phossil\Inspector\Settings\GetTraceSettings\GetTraceSettings;
use Phossil\Inspector\Settings\TraceLoopSettings\TraceLoopSettings;

interface PhpReaderTraceLoopInterface
{
    /** @return Generator<TraceMessage> */
    public function run(
        TraceLoopSettings $loop_settings,
        TargetProcessDescriptor $target_process_descriptor,
        GetTraceSettings $get_trace_settings
    ): Generator;
}
