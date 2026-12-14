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

use Phossil\Lib\Log\Log;
use Phossil\Lib\Loop\LoopMiddlewareInterface;

final class ExitLoopOnSpecificExceptionMiddleware implements LoopMiddlewareInterface
{
    /** @param list<class-string<\Throwable>> $exception_names */
    public function __construct(
        private array $exception_names,
        private LoopMiddlewareInterface $chain,
    ) {
    }
    #[\Override]
    public function invoke(): bool
    {
        try {
            return $this->chain->invoke();
        } catch (\Throwable $e) {
            foreach ($this->exception_names as $exception_name) {
                /** @psalm-suppress DocblockTypeContradiction */
                if (is_a($e, $exception_name)) {
                    Log::debug(
                        $e->getMessage(),
                        [
                            'trace' => $e->getTrace()
                        ]
                    );
                    return false;
                }
            }
            throw $e;
        }
    }
}
