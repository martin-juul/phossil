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

use Phossil\Lib\PhpInternals\Types\Zend\ZendExecuteData;
use Phossil\Lib\Process\MemoryLocation;
use Phossil\Lib\Process\Pointer\Dereferencer;

final class CallFrameVariableTableMemoryLocation extends MemoryLocation
{
    public static function fromZendExecuteData(ZendExecuteData $zend_execute_data, Dereferencer $dereferencer): self
    {
        $variable_table_pointer = $zend_execute_data->getVariableTablePointer($dereferencer);
        return new self(
            $variable_table_pointer->address,
            $variable_table_pointer->size,
        );
    }
}
