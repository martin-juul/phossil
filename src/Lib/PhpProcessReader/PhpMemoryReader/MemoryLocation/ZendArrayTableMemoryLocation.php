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

use Phossil\Lib\PhpInternals\Types\Zend\ZendArray;
use Phossil\Lib\Process\MemoryLocation;

final class ZendArrayTableMemoryLocation extends MemoryLocation
{
    public function __construct(
        int $address,
        int $size,
        public bool $is_packed,
    ) {
        parent::__construct($address, $size);
    }

    public static function fromZendArray(ZendArray $zend_array): self
    {
        return new self(
            $zend_array->getRealTableAddress(),
            $zend_array->getUsedTableSize(),
            $zend_array->isPacked(),
        );
    }
}
