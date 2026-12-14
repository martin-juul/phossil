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

namespace Phossil\Converter\Magband;

use Phossil\Converter\ParsedCallFrame;
use Phossil\Converter\ParsedCallTrace;
use Phossil\Lib\PhpProcessReader\CallTraceReader\CallTrace;
use Phossil\Lib\PhpProcessReader\CallTraceReader\MergedCallTrace;

final class CallTraceConverter
{
    public static function toParsed(CallTrace $call_trace): ParsedCallTrace
    {
        $frames = [];
        foreach ($call_trace->call_frames as $call_frame) {
            $opcode = $call_frame->getOpcodeName();
            $frames[] = new ParsedCallFrame(
                $call_frame->getFullyQualifiedFunctionName(),
                $call_frame->file_name,
                $call_frame->getLineno(),
                opcode_name: $opcode !== '' ? $opcode : null,
            );
        }
        return new ParsedCallTrace(...$frames);
    }

    public static function mergedToParsed(MergedCallTrace $merged): ParsedCallTrace
    {
        $frames = [];
        foreach ($merged->frames as $merged_frame) {
            if ($merged_frame->nativeFrame !== null) {
                $native = $merged_frame->nativeFrame;
                $frames[] = new ParsedCallFrame(
                    $native->symbol_name,
                    $native->module_name,
                    0,
                    frame_type: ParsedCallFrame::TYPE_NATIVE,
                    module_name: $native->module_name,
                    symbol_offset: $native->offset,
                );
            } elseif ($merged_frame->phpFrame !== null) {
                $php = $merged_frame->phpFrame;
                $opcode = $php->getOpcodeName();
                $frames[] = new ParsedCallFrame(
                    $php->getFullyQualifiedFunctionName(),
                    $php->file_name,
                    $php->getLineno(),
                    opcode_name: $opcode !== '' ? $opcode : null,
                );
            }
        }
        return new ParsedCallTrace(...$frames);
    }
}
