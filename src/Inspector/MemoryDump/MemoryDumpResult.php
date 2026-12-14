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

namespace Phossil\Inspector\MemoryDump;

final class MemoryDumpResult
{
    public function __construct(
        public readonly string $output_path,
        public readonly int $region_count,
        public readonly int $total_bytes,
    ) {
    }
}
