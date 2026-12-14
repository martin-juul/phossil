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

namespace Phossil\Inspector\Watch\Daemon\Protocol;

use Phossil\Inspector\Watch\Daemon\Protocol\Message\WatchAttachMessage;
use Phossil\Inspector\Watch\Daemon\Protocol\Message\WatchDetachMessage;
use Phossil\Inspector\Watch\Daemon\Protocol\Message\WatchSettingsMessage;
use Phossil\Inspector\Watch\Daemon\Protocol\Message\WatchTraceNotifyMessage;
use Phossil\Inspector\Watch\Daemon\Protocol\Message\WatchTriggerExitMessage;
use Phossil\Inspector\Watch\Daemon\Protocol\Message\WatchTriggerMessage;
use Phossil\Lib\Amphp\MessageProtocolInterface;

interface PhpWatchWorkerProtocolInterface extends MessageProtocolInterface
{
    public function receiveSettings(): WatchSettingsMessage;

    public function receiveAttach(): WatchAttachMessage;

    public function sendTrigger(WatchTriggerMessage $message): void;

    public function sendTriggerExit(WatchTriggerExitMessage $message): void;

    public function sendTraceNotify(WatchTraceNotifyMessage $message): void;

    public function sendDetach(WatchDetachMessage $message): void;
}
