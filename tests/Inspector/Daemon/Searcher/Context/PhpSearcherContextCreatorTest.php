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

namespace Phossil\Inspector\Daemon\Searcher\Context;

use Mockery;
use Phossil\BaseTestCase;
use Phossil\Inspector\Daemon\Searcher\Controller\PhpSearcherControllerInterface;
use Phossil\Inspector\Daemon\Searcher\Controller\PhpSearcherControllerProtocol;
use Phossil\Inspector\Daemon\Searcher\Worker\PhpSearcherEntryPoint;
use Phossil\Inspector\Daemon\Searcher\Worker\PhpSearcherWorkerProtocol;
use Phossil\Lib\Amphp\ContextCreatorInterface;
use Phossil\Lib\Amphp\ContextInterface;
use PHPUnit\Framework\TestCase;

class PhpSearcherContextCreatorTest extends BaseTestCase
{
    public function testCreate()
    {
        $context = Mockery::mock(ContextInterface::class);
        $context_creator = Mockery::mock(ContextCreatorInterface::class);
        $context_creator->expects()
            ->create(
                PhpSearcherEntryPoint::class,
                PhpSearcherWorkerProtocol::class,
                PhpSearcherControllerProtocol::class
            )
            ->andReturns($context)
        ;
        $context->expects()->start();

        $php_searcher_context_creator = new PhpSearcherContextCreator($context_creator);
        $php_searcher_controller = $php_searcher_context_creator->create();
        $php_searcher_controller->start();
    }
}
