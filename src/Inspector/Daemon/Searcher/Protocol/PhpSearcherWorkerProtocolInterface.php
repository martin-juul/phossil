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

namespace Phossil\Inspector\Daemon\Searcher\Protocol;

use Phossil\Inspector\Daemon\Searcher\Protocol\Message\TargetPhpSettingsMessage;
use Phossil\Inspector\Daemon\Searcher\Protocol\Message\UpdateTargetProcessMessage;
use Phossil\Lib\Amphp\MessageProtocolInterface;

interface PhpSearcherWorkerProtocolInterface extends MessageProtocolInterface
{
    public function receiveTargetPhpSettings(): TargetPhpSettingsMessage;

    public function sendUpdateTargetProcess(UpdateTargetProcessMessage $message): void;
}
