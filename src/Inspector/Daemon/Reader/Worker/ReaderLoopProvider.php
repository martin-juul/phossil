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

use Phossil\Inspector\Settings\TraceLoopSettings\TraceLoopSettings;
use Phossil\Lib\Loop\AsyncLoop;
use Phossil\Lib\Loop\AsyncLoopBuilder;
use Phossil\Lib\Loop\AsyncLoopMiddleware\ExitLoopOnSpecificExceptionMiddlewareAsync;
use Phossil\Lib\Loop\AsyncLoopMiddleware\CallableMiddlewareAsync;
use Phossil\Lib\Loop\AsyncLoopMiddleware\NanoSleepMiddlewareAsync;
use Phossil\Lib\Loop\AsyncLoopMiddleware\RetryOnExceptionMiddlewareAsync;
use Phossil\Lib\Process\MemoryReader\MemoryReaderException;
use Phossil\Lib\Process\ProcessNotFoundException;

final class ReaderLoopProvider
{
    public function __construct(
        private AsyncLoopBuilder $loop_builder
    ) {
    }

    public function getMainLoop(callable $main, TraceLoopSettings $settings): AsyncLoop
    {
        return $this->loop_builder
            ->addProcess(
                ExitLoopOnSpecificExceptionMiddlewareAsync::class,
                [
                    [
                        ProcessNotFoundException::class,
                        IdleBudgetExceededException::class,
                    ]
                ]
            )
            ->addProcess(
                RetryOnExceptionMiddlewareAsync::class,
                [
                    $settings->max_retries,
                    [MemoryReaderException::class]
                ]
            )
            ->addProcess(NanoSleepMiddlewareAsync::class, [$settings->sleep_nano_seconds])
            ->addProcess(CallableMiddlewareAsync::class, [$main])
            ->build();
    }
}
