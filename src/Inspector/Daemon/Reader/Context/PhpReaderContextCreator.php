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

namespace Phossil\Inspector\Daemon\Reader\Context;

use Phossil\Inspector\Daemon\AutoContextRecovering;
use Phossil\Inspector\Daemon\Reader\Controller\PhpReaderController;
use Phossil\Inspector\Daemon\Reader\Controller\PhpReaderControllerInterface;
use Phossil\Inspector\Daemon\Reader\Controller\PhpReaderControllerProtocol;
use Phossil\Inspector\Daemon\Reader\Worker\PhpReaderWorkerProtocol;
use Phossil\Inspector\Daemon\Reader\Worker\PhpReaderEntryPoint;
use Phossil\Lib\Amphp\ContextCreatorInterface;

final class PhpReaderContextCreator implements PhpReaderContextCreatorInterface
{
    public function __construct(
        private ContextCreatorInterface $context_creator
    ) {
    }

    #[\Override]
    public function create(): PhpReaderControllerInterface
    {
        return new PhpReaderController(
            new AutoContextRecovering(
                fn () => $this->context_creator->create(
                    PhpReaderEntryPoint::class,
                    PhpReaderWorkerProtocol::class,
                    PhpReaderControllerProtocol::class
                )
            )
        );
    }
}
