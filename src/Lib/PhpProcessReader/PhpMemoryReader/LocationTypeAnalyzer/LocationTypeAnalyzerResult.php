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

namespace Phossil\Lib\PhpProcessReader\PhpMemoryReader\LocationTypeAnalyzer;

use Phossil\Lib\Process\MemoryLocation;

final class LocationTypeAnalyzerResult
{
    /**
     * @psalm-type PerTypeUsage = array{count: int, memory_usage: int}
     * @param array<string, PerTypeUsage> $per_type_usage
     */
    public function __construct(
        public array $per_type_usage,
    ) {
    }
}
