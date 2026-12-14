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

use Mockery;
use Phossil\BaseTestCase;
use Phossil\Inspector\Daemon\AutoContextRecovering;
use Phossil\Inspector\Daemon\Reader\Controller\PhpReaderControllerInterface;
use Phossil\Inspector\Daemon\Reader\Controller\PhpReaderControllerProtocol;
use Phossil\Inspector\Daemon\Reader\Worker\PhpReaderEntryPoint;
use Phossil\Inspector\Daemon\Reader\Worker\PhpReaderWorkerProtocol;
use Phossil\Lib\Amphp\ContextCreatorInterface;
use Phossil\Lib\Amphp\ContextInterface;

class PhpReaderContextCreatorTest extends BaseTestCase
{
    public function testCreate()
    {
        $context = Mockery::mock(ContextInterface::class);
        $context_creator = Mockery::mock(ContextCreatorInterface::class);
        $context_creator->expects()
            ->create(
                PhpReaderEntryPoint::class,
                PhpReaderWorkerProtocol::class,
                PhpReaderControllerProtocol::class
            )
            ->andReturns($context)
        ;
        $context->expects()->start();

        $php_reader_context_creator = new PhpReaderContextCreator($context_creator);
        $php_reader_controller = $php_reader_context_creator->create();

        $php_reader_controller->start();
    }
}
