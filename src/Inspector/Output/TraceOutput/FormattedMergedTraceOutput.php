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

use Phossil\Inspector\Output\OutputChannel\OutputChannel;
use Phossil\Inspector\Output\TraceFormatter\MergedCallTraceFormatter;
use Phossil\Lib\PhpProcessReader\CallTraceReader\MergedCallTrace;

final class FormattedMergedTraceOutput implements MergedTraceOutput
{
    public function __construct(
        private OutputChannel $outputChannel,
        private MergedCallTraceFormatter $formatter,
    ) {
    }

    #[\Override]
    public function outputMerged(MergedCallTrace $merged_trace, ?array $annotations = null): void
    {
        $this->outputChannel->output(
            $this->formatter->format($merged_trace, $annotations)
        );
    }
}
