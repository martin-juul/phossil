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

use Phossil\BaseTestCase;
use Phossil\Lib\PhpProcessReader\CallTraceReader\CallFrame;
use Phossil\Lib\PhpProcessReader\CallTraceReader\CallTrace;

final class CallTraceConverterTest extends BaseTestCase
{
    public function testNullOplineProducesNegativeOneLineno(): void
    {
        $call_trace = new CallTrace(
            new CallFrame('MyClass', 'myMethod', '/file.php', null),
        );

        $parsed = CallTraceConverter::toParsed($call_trace);

        $this->assertCount(1, $parsed->call_frames);
        $this->assertSame('MyClass::myMethod', $parsed->call_frames[0]->function_name);
        $this->assertSame('/file.php', $parsed->call_frames[0]->file_name);
        $this->assertSame(-1, $parsed->call_frames[0]->lineno);
    }

    public function testNullOplineRoundTripsNegativeOneThroughMagband(): void
    {
        $call_trace = new CallTrace(
            new CallFrame('', 'main', '/index.php', null),
        );

        $parsed = CallTraceConverter::toParsed($call_trace);
        $this->assertSame(-1, $parsed->call_frames[0]->lineno);

        $stream = fopen('php://memory', 'r+');
        assert($stream !== false);

        $writer = new MagbandWriter($stream, 10000);
        $writer->writeHeader();
        $writer->writeTrace($parsed);
        unset($writer);

        rewind($stream);

        $reader = new MagbandReader();
        $results = iterator_to_array($reader->read($stream));
        fclose($stream);

        $this->assertCount(1, $results);
        $this->assertSame(-1, $results[0]->trace->call_frames[0]->lineno);
    }
}
