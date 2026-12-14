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

use Phossil\Inspector\Watch\HeapStats;
use Phossil\Inspector\Watch\TriggerEvent;
use Phossil\Lib\PhpProcessReader\CallTraceReader\CallTrace;

final class WatchTriggerMessage implements WatchWorkerMessage
{
    public function __construct(
        public readonly int $pid,
        public readonly TriggerEvent $event,
        public readonly HeapStats $heap_stats,
        public readonly ?CallTrace $call_trace,
        public readonly int $eg_address = 0,
        public readonly int $cg_address = 0,
        public readonly string $php_version = '',
    ) {
    }
}
