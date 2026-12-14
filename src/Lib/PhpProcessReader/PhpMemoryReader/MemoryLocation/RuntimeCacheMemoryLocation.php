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

use Phossil\Lib\PhpInternals\Types\Zend\ZendOpArray;
use Phossil\Lib\PhpInternals\ZendTypeReader;
use Phossil\Lib\Process\MemoryLocation;
use Phossil\Lib\Process\Pointer\Dereferencer;

final class RuntimeCacheMemoryLocation extends MemoryLocation
{
    public static function fromZendOpArray(
        ZendOpArray $zend_op_array,
        Dereferencer $dereferencer,
        ZendTypeReader $zend_type_reader,
        int $map_ptr_base,
    ): self {
        $cache_address = $zend_type_reader->resolveMapPtr(
            $map_ptr_base,
            $zend_op_array->getRuntimeCacheAddress(),
            $dereferencer,
        );
        return new self(
            $cache_address,
            $zend_op_array->cache_size,
        );
    }
}
