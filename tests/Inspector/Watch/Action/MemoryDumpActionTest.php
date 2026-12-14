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

namespace Phossil\Inspector\Watch\Action;

use Mockery;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Phossil\BaseTestCase;
use Phossil\Inspector\MemoryDump\MemoryDumper;
use Phossil\Inspector\MemoryDump\MemoryDumpResult;
use Phossil\Inspector\Settings\TargetPhpSettings\TargetPhpSettings;
use Phossil\Inspector\Watch\DiskUsageTracker;
use Phossil\Inspector\Watch\HeapStats;
use Phossil\Inspector\Watch\TriggerEvent;
use Phossil\Inspector\Watch\WatchContext;
use Phossil\Lib\Process\ProcessSpecifier;
use Phossil\Lib\Process\ProcessStopper\ProcessStopper;

#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class MemoryDumpActionTest extends BaseTestCase
{
    public function testName(): void
    {
        $dumper = Mockery::mock(
            'overload:' . MemoryDumper::class,
        );
        $stopper = Mockery::mock('overload:' . ProcessStopper::class);
        $action = new MemoryDumpAction(
            $dumper,
            $stopper,
            new TargetPhpSettings(php_version: 'v84'),
            0x1000,
            0x2000,
            sys_get_temp_dir(),
            new DiskUsageTracker(1024 * 1024),
        );
        $this->assertSame('memory-dump', $action->name());
    }

    public function testSkipsWhenDiskLimitReached(): void
    {
        $dumper = Mockery::mock(
            'overload:' . MemoryDumper::class,
        );
        $dumper->shouldNotReceive('dump');

        $tracker = new DiskUsageTracker(10);
        $tmp = tempnam(sys_get_temp_dir(), 'phossil_');
        $this->assertNotFalse($tmp);
        file_put_contents($tmp, str_repeat('x', 100));
        $tracker->recordFile($tmp);
        unlink($tmp);

        $stopper = Mockery::mock('overload:' . ProcessStopper::class);
        $action = new MemoryDumpAction(
            $dumper,
            $stopper,
            new TargetPhpSettings(php_version: 'v84'),
            0x1000,
            0x2000,
            sys_get_temp_dir(),
            $tracker,
        );

        $action->execute(
            new TriggerEvent('test', 'desc', 100.0),
            new ProcessSpecifier(1),
            $this->makeContext(),
        );
    }

    public function testExecutesDump(): void
    {
        $result = new MemoryDumpResult('/tmp/test.dump', 5, 1024);
        $dumper = Mockery::mock(
            'overload:' . MemoryDumper::class,
        );
        $dumper->shouldReceive('dump')->once()->andReturn($result);
        $stopper = Mockery::mock('overload:' . ProcessStopper::class);
        $stopper->shouldReceive('stop')->once()->andReturn(true);
        $stopper->shouldReceive('resume')->once();

        $action = new MemoryDumpAction(
            $dumper,
            $stopper,
            new TargetPhpSettings(php_version: 'v84'),
            0x1000,
            0x2000,
            sys_get_temp_dir(),
            new DiskUsageTracker(1024 * 1024),
        );

        $action->execute(
            new TriggerEvent('mem', 'desc', 100.0),
            new ProcessSpecifier(42),
            $this->makeContext(),
        );
    }

    public function testPassesIncludeBinaryFlag(): void
    {
        $result = new MemoryDumpResult('/tmp/test.dump', 5, 1024);
        $dumper = Mockery::mock(
            'overload:' . MemoryDumper::class,
        );
        $dumper->shouldReceive('dump')
            ->once()
            ->withArgs(function (
                ProcessSpecifier $ps,
                TargetPhpSettings $tps,
                int $eg,
                int $cg,
                string $path,
                bool $include_binary,
            ): bool {
                return $include_binary === true;
            })
            ->andReturn($result);

        $stopper = Mockery::mock('overload:' . ProcessStopper::class);
        $stopper->shouldReceive('stop')->once()->andReturn(true);
        $stopper->shouldReceive('resume')->once();

        $action = new MemoryDumpAction(
            $dumper,
            $stopper,
            new TargetPhpSettings(php_version: 'v84'),
            0x1000,
            0x2000,
            sys_get_temp_dir(),
            new DiskUsageTracker(1024 * 1024),
            true,
        );

        $action->execute(
            new TriggerEvent('mem', 'desc', 100.0),
            new ProcessSpecifier(42),
            $this->makeContext(),
        );
    }

    public function testHandlesDumpException(): void
    {
        $dumper = Mockery::mock(
            'overload:' . MemoryDumper::class,
        );
        $dumper->shouldReceive('dump')->once()->andThrow(
            new \RuntimeException('chunk not found'),
        );

        $stopper = Mockery::mock('overload:' . ProcessStopper::class);
        $stopper->shouldReceive('stop')->once()->andReturn(true);
        $stopper->shouldReceive('resume')->once();

        $action = new MemoryDumpAction(
            $dumper,
            $stopper,
            new TargetPhpSettings(php_version: 'v84'),
            0x1000,
            0x2000,
            sys_get_temp_dir(),
            new DiskUsageTracker(1024 * 1024),
        );

        // Should not throw — gracefully catches
        $action->execute(
            new TriggerEvent('mem', 'desc', 100.0),
            new ProcessSpecifier(42),
            $this->makeContext(),
        );
        $this->assertTrue(true); // No exception
    }

    private function makeContext(): WatchContext
    {
        return new WatchContext(
            pid: 1,
            heap_stats: new HeapStats(1024, 2048, 1024, 0),
            call_trace: null,
            timestamp: 100.0,
            previous: null,
        );
    }
}
