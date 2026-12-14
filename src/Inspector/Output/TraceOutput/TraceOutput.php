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

namespace Phossil\Inspector\Output\TraceOutput;

use Phossil\Lib\PhpProcessReader\CallTraceReader\CallTrace;

interface TraceOutput
{
    /**
     * @param array<string, string>|null $annotations optional per-sample
     *     key/value metadata (e.g. peeked variable values). Implementations
     *     that do not support annotations MUST silently ignore this argument.
     */
    public function output(CallTrace $call_trace, ?array $annotations = null): void;
}
