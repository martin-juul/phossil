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

use Phossil\Lib\PhpProcessReader\PhpMemoryReader\ReferenceContext\ReferenceContext;
use Phossil\Lib\Process\MemoryLocation;

final class ReferenceCountAnalyzer
{
    public function add(ReferenceContext $reference_context, MemoryLocation $memory_location): void
    {
    }
}
