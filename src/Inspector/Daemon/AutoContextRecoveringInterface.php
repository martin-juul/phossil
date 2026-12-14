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

namespace Phossil\Inspector\Daemon;

use Phossil\Lib\Amphp\ContextInterface;
use Phossil\Lib\Amphp\MessageProtocolInterface;

/** @template T of MessageProtocolInterface */
interface AutoContextRecoveringInterface
{
    public function recreateContext(): void;

    /** @return ContextInterface<T> */
    public function getContext(): ContextInterface;

    /**
     * @template TReturn
     * @param \Closure(T):TReturn $callback
     * @return TReturn
     */
    public function withAutoRecover(
        \Closure $callback,
        string $log_message_on_retry,
    ): mixed;

    /** @param \Closure():void $callback */
    public function onRecover(\Closure $callback): void;
}
