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

namespace Phossil\Inspector\Output\TraceFormatter\Compat;

use Phossil\Inspector\Output\TraceFormatter\CallTraceFormatter;
use Phossil\Lib\PhpProcessReader\CallTraceReader\CallTrace;

use function join;

final class CompatCallTraceFormatter implements CallTraceFormatter
{
    private static ?self $cache;

    public function __construct(
        private CompatCallFrameFormatter $call_frame_formatter,
    ) {
    }

    public static function getInstance(): self
    {
        if (!isset(self::$cache)) {
            self::$cache = new self(new CompatCallFrameFormatter());
        }
        return self::$cache;
    }

    #[\Override]
    public function format(CallTrace $call_trace, ?array $annotations = null): string
    {
        // The compat format has no way to express annotations without
        // breaking consumers that expect a bare frame list, so they are
        // intentionally ignored here. Callers that need per-sample
        // annotations should use the phpspy template instead.
        $frames = [];
        foreach ($call_trace->call_frames as $call_frame) {
            $frames[] = $this->call_frame_formatter->format($call_frame);
        }
        return join(PHP_EOL, $frames);
    }
}
