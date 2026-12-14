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

namespace Phossil\Inspector;

use Phossil\Inspector\Settings\TraceLoopSettings\TraceLoopSettings;
use Phossil\Lib\Console\EchoBackCanceller;
use Phossil\Lib\Loop\Loop;
use Phossil\Lib\Loop\LoopBuilder;
use Phossil\Lib\Loop\LoopMiddleware\ExitLoopOnSpecificExceptionMiddleware;
use Phossil\Lib\Loop\LoopMiddleware\CallableMiddleware;
use Phossil\Lib\Loop\LoopMiddleware\KeyboardCancelMiddleware;
use Phossil\Lib\Loop\LoopMiddleware\NanoSleepMiddleware;
use Phossil\Lib\Loop\LoopMiddleware\RetryOnExceptionMiddleware;
use Phossil\Lib\Loop\LoopMiddleware\SignalCancelMiddleware;
use Phossil\Lib\Process\MemoryReader\MemoryReaderException;
use Phossil\Lib\Process\ProcessNotFoundException;

final class TraceLoopProvider
{
    public function __construct(
        private LoopBuilder $loop_builder
    ) {
    }

    public function getMainLoop(callable $main, TraceLoopSettings $settings): Loop
    {
        return $this->loop_builder
            ->addProcess(ExitLoopOnSpecificExceptionMiddleware::class, [[ProcessNotFoundException::class]])
            ->addProcess(RetryOnExceptionMiddleware::class, [$settings->max_retries, [MemoryReaderException::class]])
            ->addProcess(SignalCancelMiddleware::class, [])
            ->addProcess(KeyboardCancelMiddleware::class, [$settings->cancel_key, new EchoBackCanceller()])
            ->addProcess(NanoSleepMiddleware::class, [$settings->sleep_nano_seconds])
            ->addProcess(CallableMiddleware::class, [$main])
            ->build();
    }
}
