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

namespace Phossil\Inspector\Watch\Daemon\Context;

use Phossil\Inspector\Daemon\AutoContextRecovering;
use Phossil\Inspector\Watch\Daemon\Controller\PhpWatchController;
use Phossil\Inspector\Watch\Daemon\Controller\PhpWatchControllerInterface;
use Phossil\Inspector\Watch\Daemon\Controller\PhpWatchControllerProtocol;
use Phossil\Inspector\Watch\Daemon\Worker\PhpWatchEntryPoint;
use Phossil\Inspector\Watch\Daemon\Worker\PhpWatchWorkerProtocol;
use Phossil\Lib\Amphp\ContextCreatorInterface;

final class PhpWatchContextCreator
{
    public function __construct(
        private ContextCreatorInterface $context_creator,
    ) {
    }

    public function create(): PhpWatchControllerInterface
    {
        return new PhpWatchController(
            new AutoContextRecovering(
                fn () => $this->context_creator->create(
                    PhpWatchEntryPoint::class,
                    PhpWatchWorkerProtocol::class,
                    PhpWatchControllerProtocol::class,
                )
            )
        );
    }
}
