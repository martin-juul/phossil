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

namespace Phossil\Inspector\Daemon\Searcher\Worker;

use Amp\Sync\Channel;
use Phossil\Inspector\Daemon\Searcher\Protocol\Message\TargetPhpSettingsMessage;
use Phossil\Inspector\Daemon\Searcher\Protocol\Message\UpdateTargetProcessMessage;
use Phossil\Inspector\Daemon\Searcher\Protocol\PhpSearcherWorkerProtocolInterface;

final class PhpSearcherWorkerProtocol implements PhpSearcherWorkerProtocolInterface
{
    public function __construct(
        private Channel $channel
    ) {
    }

    #[\Override]
    public static function createFromChannel(Channel $channel): static
    {
        return new self($channel);
    }

    #[\Override]
    public function receiveTargetPhpSettings(): TargetPhpSettingsMessage
    {
        /** @var TargetPhpSettingsMessage */
        return $this->channel->receive();
    }

    #[\Override]
    public function sendUpdateTargetProcess(UpdateTargetProcessMessage $message): void
    {
        $this->channel->send($message);
    }
}
