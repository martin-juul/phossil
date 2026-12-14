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

use Phossil\Converter\Magband\CallTraceConverter;
use Phossil\Converter\Magband\SegmentedMagbandWriter;
use Phossil\Lib\PhpProcessReader\CallTraceReader\CallTrace;

final class SegmentedMagbandOutput implements TraceOutput
{
    private ?int $start_hrtime_ns = null;

    public function __construct(
        private SegmentedMagbandWriter $writer,
    ) {
    }

    #[\Override]
    public function output(CallTrace $call_trace, ?array $annotations = null): void
    {
        $now_ns = hrtime(true);
        if ($this->start_hrtime_ns === null) {
            $this->start_hrtime_ns = $now_ns;
        }

        $timestamp_us = (int)(($now_ns - $this->start_hrtime_ns) / 1000);
        $this->writer->writeTrace(
            CallTraceConverter::toParsed($call_trace),
            $timestamp_us,
            $annotations,
        );
    }

    public function finish(): void
    {
        $this->writer->finish();
    }
}
