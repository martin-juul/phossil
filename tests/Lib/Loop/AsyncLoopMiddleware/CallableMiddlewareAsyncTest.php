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

namespace Phossil\Lib\Loop\AsyncLoopMiddleware;

use Phossil\BaseTestCase;

class CallableMiddlewareAsyncTest extends BaseTestCase
{
    public function testInvoke(): void
    {
        $callable_middleware = new CallableMiddlewareAsync(
            function () {
                yield 42;
            }
        );
        $generator = $callable_middleware->invoke();
        $result = $generator->current();
        $this->assertSame(42, $result);
        $result = $generator->send(null);
        $this->assertNull($result);
    }
}
