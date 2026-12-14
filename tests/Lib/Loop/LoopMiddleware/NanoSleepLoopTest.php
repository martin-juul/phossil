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

namespace Phossil\Lib\Loop\LoopMiddleware;

use Phossil\BaseTestCase;

class NanoSleepLoopTest extends BaseTestCase
{
    public function testReturnFalseIfChainFailed(): void
    {
        time();
        $nano_sleep_loop = new NanoSleepMiddleware(
            0,
            new CallableMiddleware(fn () => false)
        );
        $this->assertFalse($nano_sleep_loop->invoke());
    }

    public function testReturnTrueIfChainSucceed(): void
    {
        $nano_sleep_loop = new NanoSleepMiddleware(
            0,
            new CallableMiddleware(fn () => true)
        );
        $this->assertTrue($nano_sleep_loop->invoke());
    }
}
