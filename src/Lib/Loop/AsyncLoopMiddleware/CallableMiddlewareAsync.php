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

use Phossil\Lib\Loop\AsyncLoopMiddlewareInterface;

final class CallableMiddlewareAsync implements AsyncLoopMiddlewareInterface
{
    private $callable;

    public function __construct(callable $callable)
    {
        $this->callable = $callable;
    }

    #[\Override]
    public function invoke(): \Generator
    {
        /** @var bool */
        yield from ($this->callable)();
    }
}
