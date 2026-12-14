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

namespace Phossil\Inspector\Daemon\Reader\Protocol;

use Phossil\Inspector\Daemon\Reader\Protocol\Message\DetachWorkerMessage;
use Phossil\Inspector\Daemon\Reader\Protocol\Message\TraceMessage;
use Phossil\Inspector\Daemon\Reader\Protocol\Message\AttachMessage;
use Phossil\Inspector\Daemon\Reader\Protocol\Message\SetSettingsMessage;
use Phossil\Lib\Amphp\MessageProtocolInterface;

interface PhpReaderWorkerProtocolInterface extends MessageProtocolInterface
{
    public function receiveSettings(): SetSettingsMessage;

    public function receiveAttach(): AttachMessage;

    public function sendTrace(TraceMessage $message): void;

    public function sendDetachWorker(DetachWorkerMessage $message): void;
}
