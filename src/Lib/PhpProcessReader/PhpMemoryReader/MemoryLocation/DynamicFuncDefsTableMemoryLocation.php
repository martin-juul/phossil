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
use Phossil\Lib\Process\MemoryLocation;

final class DynamicFuncDefsTableMemoryLocation extends MemoryLocation
{
    public static function fromZendOpArray(ZendOpArray $zend_op_array): self
    {
        assert($zend_op_array->dynamic_func_defs !== null);
        return new self(
            $zend_op_array->dynamic_func_defs->address,
            $zend_op_array->dynamic_func_defs->size,
        );
    }
}
