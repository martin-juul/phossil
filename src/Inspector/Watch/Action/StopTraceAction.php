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

use Phossil\Inspector\Watch\TraceSession;
use Phossil\Inspector\Watch\TriggerEvent;
use Phossil\Inspector\Watch\WatchContext;
use Phossil\Lib\Process\ProcessSpecifier;

/**
 * Stops the continuous trace recording session.
 *
 * Intended for use as an on-exit action, paired with
 * ContinuousTraceAction on-enter.
 */
final class StopTraceAction implements ActionInterface
{
    public function __construct(
        private TraceSession $trace_session,
    ) {
    }

    #[\Override]
    public function name(): string
    {
        return 'stop-trace';
    }

    #[\Override]
    public function execute(
        TriggerEvent $event,
        ProcessSpecifier $process,
        WatchContext $context,
    ): void {
        $this->trace_session->stop();
    }
}
