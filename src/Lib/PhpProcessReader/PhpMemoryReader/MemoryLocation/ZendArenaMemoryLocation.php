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

namespace Phossil\Lib\PhpProcessReader\PhpMemoryReader\MemoryLocation;

use Phossil\Lib\PhpInternals\Types\Zend\ZendArena;
use Phossil\Lib\Process\MemoryLocation;

final class ZendArenaMemoryLocation extends MemoryLocation
{
    public static function fromZendArena(ZendArena $arena): self
    {
        return new self(
            $arena->getPointer()->address,
            $arena->end - $arena->getPointer()->address,
        );
    }
}
