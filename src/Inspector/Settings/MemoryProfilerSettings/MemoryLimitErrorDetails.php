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

namespace Phossil\Inspector\Settings\MemoryProfilerSettings;

final class MemoryLimitErrorDetails
{
    public function __construct(
        public string $file,
        public int $line,
        public int $max_challenge_depth,
    ) {
    }
}
