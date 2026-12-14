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

use Phossil\Lib\Process\MemoryLocation;

abstract class RefcountedMemoryLocation extends MemoryLocation
{
    public function __construct(
        int $address,
        int $size,
        public int $refcount,
        public int $type_info,
    ) {
        parent::__construct($address, $size);
    }
}
