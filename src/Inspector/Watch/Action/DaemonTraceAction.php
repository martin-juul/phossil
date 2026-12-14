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

namespace Phossil\Inspector\Watch\Action;

use Phossil\Inspector\Output\TraceOutput\TraceOutput;
use Phossil\Inspector\Watch\TriggerEvent;
use Phossil\Inspector\Watch\WatchContext;
use Phossil\Lib\Process\ProcessSpecifier;

/**
 * Trace action for daemon mode.
 * Outputs the call trace already available in WatchContext (received from worker).
 */
final class DaemonTraceAction implements ActionInterface
{
    public function __construct(
        private TraceOutput $trace_output,
    ) {
    }

    #[\Override]
    public function name(): string
    {
        return 'trace-once';
    }

    #[\Override]
    public function execute(
        TriggerEvent $event,
        ProcessSpecifier $process,
        WatchContext $context,
    ): void {
        if ($context->call_trace !== null) {
            $this->trace_output->output($context->call_trace);
        }
    }
}
