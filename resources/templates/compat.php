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

use Phossil\Inspector\Output\TraceFormatter\Compat\CompatCallTraceFormatter;
use Phossil\Lib\PhpProcessReader\CallTraceReader\CallTrace;

/** @var CallTrace $call_trace */

echo CompatCallTraceFormatter::getInstance()->format($call_trace) , "\n";
echo "\n";
