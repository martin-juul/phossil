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

namespace Phossil\Inspector\MemoryDump;

use DI\ContainerBuilder;
use PHPUnit\Framework\Attributes\DataProviderExternal;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Phossil\BaseTestCase;
use Phossil\Inspector\Settings\TargetPhpSettings\TargetPhpSettings;
use Phossil\Lib\PhpProcessReader\PhpGlobalsFinder;
use Phossil\Lib\Process\ProcessSpecifier;
use Phossil\TargetPhpVmProvider;

#[Group('swoole')]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class SwooleMemoryDumpTest extends BaseTestCase
{
    /** @var resource|null */
    private $child = null;

    private ?string $output_path = null;

    protected function tearDown(): void
    {
        if ($this->output_path !== null) {
            @unlink($this->output_path);
        }
        if (!is_null($this->child)) {
            $child_status = proc_get_status($this->child);
            if (is_array($child_status) && $child_status['running']) {
                posix_kill($child_status['pid'], SIGKILL);
            }
        }
    }

    #[DataProviderExternal(TargetPhpVmProvider::class, 'swooleSupported')]
    public function testMemoryDumpFromSwooleCoroutine(
        string $php_version,
        string $docker_image_name,
    ): void {
        if ($php_version === 'skip') {
            $this->markTestSkipped('no Swoole PHP target selected');
        }
        $target_script = <<<'CODE'
        <?php
        $keep = [];
        for ($i = 0; $i < 32; $i++) {
            $keep[] = str_repeat('p', 65536);
        }
        Swoole\Coroutine\run(function () {
            fputs(STDOUT, "ready\n");
            Swoole\Coroutine::sleep(60);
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
            ->addDefinitions(dirname(__DIR__, 3) . '/config/di.php')
            ->build();
        /** @var PhpGlobalsFinder $globals_finder */
        $globals_finder = $container->get(PhpGlobalsFinder::class);
        /** @var MemoryDumper $memory_dumper */
        $memory_dumper = $container->get(MemoryDumper::class);

        $target_php_settings = new TargetPhpSettings(
            php_version: $php_version,
        );
        $process = new ProcessSpecifier($pid);
        $eg_address = $globals_finder->findExecutorGlobals($process, $target_php_settings);
        $cg_address = $globals_finder->findCompilerGlobals($process, $target_php_settings);

        $this->output_path = sys_get_temp_dir()
            . '/phossil_swoole_dump_' . uniqid('', true) . '.rdump';
        $memory_dumper->dump(
            $process,
            $target_php_settings,
            $eg_address,
            $cg_address,
            $this->output_path,
            include_heap: true,
        );

        $this->assertFileExists($this->output_path);
        $this->assertGreaterThan(0, filesize($this->output_path));
        $this->assertSame(
            "PDUMP\0\0\0",
            file_get_contents($this->output_path, false, null, 0, 8),
        );
    }
}
