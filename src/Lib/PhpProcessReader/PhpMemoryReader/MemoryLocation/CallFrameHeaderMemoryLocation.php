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

final class CallFrameHeaderMemoryLocation extends MemoryLocation
{
    public static function fromZendExecuteData(ZendExecuteData $zend_execute_data): self
    {
        return new self(
            $zend_execute_data->getPointer()->address,
            $zend_execute_data->getPointer()->size,
        );
    }
}
