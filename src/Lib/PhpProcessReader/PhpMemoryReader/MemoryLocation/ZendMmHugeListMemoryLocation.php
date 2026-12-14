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

use Phossil\Lib\PhpInternals\Types\Zend\ZendMmHugeList;
use Phossil\Lib\Process\MemoryLocation;

final class ZendMmHugeListMemoryLocation extends MemoryLocation
{
    public static function fromZendMmHugeList(ZendMmHugeList $zend_mm_huge_list): self
    {
        return new self(
            $zend_mm_huge_list->getPointer()->address,
            $zend_mm_huge_list->getPointer()->size,
        );
    }
}
