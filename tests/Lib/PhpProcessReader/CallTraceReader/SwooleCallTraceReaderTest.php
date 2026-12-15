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

namespace Phossil\Lib\PhpProcessReader\CallTraceReader;

use DI\ContainerBuilder;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Phossil\BaseTestCase;
use Phossil\Inspector\Settings\TargetPhpSettings\TargetPhpSettings;
use Phossil\Lib\PhpInternals\Opcodes\OpcodeFactory;
use Phossil\Lib\PhpInternals\ZendTypeReader;
use Phossil\Lib\PhpInternals\ZendTypeReaderCreator;
use Phossil\Lib\PhpProcessReader\PhpGlobalsFinder;
use Phossil\Lib\Process\MemoryReader\MemoryReader;
use Phossil\Lib\Process\ProcessSpecifier;
use Phossil\TargetPhpVmProvider;

#[Group('swoole')]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class SwooleCallTraceReaderTest extends BaseTestCase
{
    /** @var resource|null */
    private $child = null;

    protected function tearDown(): void
    {
        if (!is_null($this->child)) {
            $child_status = proc_get_status($this->child);
            if (is_array($child_status) && $child_status['running']) {
                posix_kill($child_status['pid'], SIGKILL);
            }
        }
    }

    #[DataProviderExternal(TargetPhpVmProvider::class, 'swooleSupported')]
    public function testReadCallTraceFromSwooleCoroutine(
        string $php_version,
        string $docker_image_name,
    ): void {
        if ($php_version === 'skip') {
            $this->markTestSkipped('no Swoole PHP target selected');
        }
        $target_script = <<<'CODE'
        <?php
        function phossilSwooleHotInner(): void
        {
            $acc = 0;
            for ($i = 0; $i < 50000; $i++) {
                $acc += strlen("swoole-{$i}");
            }
            if ($acc === -1) {
                echo $acc;
            }
        }
        function phossilSwooleHotOuter(): void
        {
            while (true) {
                phossilSwooleHotInner();
            }
        }
        Swoole\Coroutine\run(function () {
            fputs(STDOUT, "ready\n");
            phossilSwooleHotOuter();
        });
        CODE;

        $pipes = [];
        [$this->child, $pid] = TargetPhpVmProvider::runScriptViaSwooleContainer(
            $target_script,
            $pipes,
            $docker_image_name,
        );
        [$ready, $seen] = TargetPhpVmProvider::waitForMarkerLine($pipes[1], 'ready');
        $this->assertTrue($ready, "child did not print 'ready'. Got: " . var_export($seen, true));

        $container = (new ContainerBuilder())
            ->addDefinitions(dirname(__DIR__, 4) . '/config/di.php')
            ->build();
        /** @var PhpGlobalsFinder $globals_finder */
        $globals_finder = $container->get(PhpGlobalsFinder::class);
        /** @var ZendTypeReaderCreator $type_reader_creator */
        $type_reader_creator = $container->get(ZendTypeReaderCreator::class);

        $target_php_settings = new TargetPhpSettings(
            php_version: $php_version,
        );
        $process = new ProcessSpecifier($pid);
        $eg_address = $globals_finder->findExecutorGlobals($process, $target_php_settings);
        $sg_address = $globals_finder->findSAPIGlobals($process, $target_php_settings);

        $call_trace = (new CallTraceReader(
            new MemoryReader(),
            $type_reader_creator,
            new OpcodeFactory(),
        ))->readCallTrace(
            $pid,
            $php_version,
            $eg_address,
            $sg_address,
            PHP_INT_MAX,
            new TraceCache(),
        );

        $names = array_map(
            static fn ($frame): string => $frame->getFullyQualifiedFunctionName(),
            $call_trace->call_frames,
        );
        $this->assertContains('phossilSwooleHotInner', $names);
        $this->assertContains('phossilSwooleHotOuter', $names);
    }
}
