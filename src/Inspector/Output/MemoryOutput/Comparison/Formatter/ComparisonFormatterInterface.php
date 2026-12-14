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

namespace Phossil\Inspector\Output\MemoryOutput\Comparison\Formatter;

use Phossil\Inspector\Output\MemoryOutput\Comparison\ComparisonResult;

interface ComparisonFormatterInterface
{
    public function format(ComparisonResult $result): string;
}
