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
use Phossil\Inspector\Watch\Daemon\Protocol\Message\WatchSettingsMessage;
use Phossil\Inspector\Watch\Daemon\Protocol\Message\WatchWorkerMessage;
use Phossil\Lib\Amphp\MessageProtocolInterface;

interface PhpWatchControllerProtocolInterface extends MessageProtocolInterface
{
    public function sendSettings(WatchSettingsMessage $message): void;

    public function sendAttach(WatchAttachMessage $message): void;

    public function receiveMessage(): WatchWorkerMessage;
}
