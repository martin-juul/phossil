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

namespace Phossil\Lib\Dwarf;

/** @psalm-immutable */
final class NativeTrace
{
    /** @var NativeFrame[] */
    public readonly array $frames;

    public function __construct(NativeFrame ...$frames)
    {
        $this->frames = $frames;
    }
}
