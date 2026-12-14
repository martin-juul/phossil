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

namespace Phossil\Inspector\Daemon\Reader\Controller;

use Phossil\Inspector\Daemon\Dispatcher\TargetProcessDescriptor;
use Phossil\Inspector\Daemon\Reader\Protocol\Message\DetachWorkerMessage;
use Phossil\Inspector\Daemon\Reader\Protocol\Message\TraceMessage;
use Phossil\Inspector\Settings\GetTraceSettings\GetTraceSettings;
use Phossil\Inspector\Settings\OutputSettings\OutputSettings;
use Phossil\Inspector\Settings\TraceLoopSettings\TraceLoopSettings;

interface PhpReaderControllerInterface
{
    public function start(): void;

    public function isRunning(): bool;

    public function sendSettings(
        TraceLoopSettings $loop_settings,
        GetTraceSettings $get_trace_settings,
        ?OutputSettings $output_settings = null,
    ): void;

    public function sendAttach(TargetProcessDescriptor $process_descriptor): void;

    public function receiveTraceOrDetachWorker(): TraceMessage|DetachWorkerMessage;
}
