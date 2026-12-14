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

use PHPUnit\Framework\Attributes\DataProviderExternal;
use Phossil\Lib\PhpProcessReader\MainExecutable\ProcExeReadlinkResolver;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Phossil\BaseTestCase;
use Phossil\Inspector\Settings\TargetPhpSettings\TargetPhpSettings;
use Phossil\Lib\ByteStream\IntegerByteSequence\LittleEndianReader;
use Phossil\Lib\Elf\Parser\Elf64Parser;
use Phossil\Lib\Elf\Process\LinkMapLoader;
use Phossil\Lib\Elf\Process\PerBinarySymbolCacheRetriever;
use Phossil\Lib\Elf\Process\ProcessModuleSymbolReaderCreator;
use Phossil\Lib\Elf\SymbolResolver\Elf64SymbolResolverCreator;
use Phossil\Lib\Elf\Process\BinaryAnalysisCache;
use Phossil\Lib\File\CatFileReader;
use Phossil\Lib\File\PathResolver\ContainerAwarePathResolver;
use Phossil\Lib\PhpInternals\Opcodes\OpcodeFactory;
use Phossil\Lib\PhpInternals\ZendTypeReaderCreator;
use Phossil\Lib\PhpProcessReader\PhpGlobalsFinder;
use Phossil\Lib\PhpProcessReader\PhpSymbolReaderCreator;
use Phossil\Lib\PhpProcessReader\PhpTsrmLsCacheFinder;
use Phossil\Lib\PhpProcessReader\TsrmGlobalsResolver;
use Phossil\Lib\Elf\Process\BinaryFingerprintCreator;
use Phossil\Lib\Process\MemoryMap\ProcessMemoryMapCreator;
use Phossil\Lib\Process\MemoryReader\MemoryReader;
use Phossil\Lib\Process\ProcessSpecifier;
use Phossil\TargetPhpVmProvider;

#[Group('target-version')]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class CallTraceReaderTest extends BaseTestCase
{
    /** @var resource|null */
    private $child = null;

    protected function tearDown(): void
    {
        if (!is_null($this->child)) {
            $child_status = proc_get_status($this->child);
            if (is_array($child_status)) {
                if ($child_status['running']) {
                    posix_kill($child_status['pid'], SIGKILL);
                }
            }
        }
    }

    #[DataProviderExternal(TargetPhpVmProvider::class, 'allSupported')]
    public function testReadCallTrace(string $php_version, string $docker_image_name): void
    {
        $memory_reader = new MemoryReader();
        $executor_globals_reader = new CallTraceReader(
            $memory_reader,
            new ZendTypeReaderCreator(),
            new OpcodeFactory()
        );
        $target_script =
            <<<CODE
            <?php
            class A {
                public function wait() {
                    fgets(STDIN);
                }
            }
            \$object = new A;
            fputs(STDOUT, "a\n");
            \$object->wait();
            CODE
        ;
        $pipes = [];
        [$this->child, $pid] = TargetPhpVmProvider::runScriptViaContainer(
            $docker_image_name,
            $target_script,
            $pipes
        );

        [$ready, $seen] = TargetPhpVmProvider::waitForMarkerLine($pipes[1], 'a');
        $this->assertTrue($ready, "child did not print 'a'. Got: " . var_export($seen, true));
        $child_status = proc_get_status($this->child);
        $this->assertSame(true, $child_status['running']);
        $php_symbol_reader_creator = new PhpSymbolReaderCreator(
            new ProcessModuleSymbolReaderCreator(
                new Elf64SymbolResolverCreator(
                    new CatFileReader(),
                    new Elf64Parser(
                        new LittleEndianReader()
                    )
                ),
                $memory_reader,
                new PerBinarySymbolCacheRetriever(),
                new LittleEndianReader(),
                new LinkMapLoader(
                    $memory_reader,
                    new LittleEndianReader()
                ),
                new ContainerAwarePathResolver(),
                $binary_analysis_cache = new BinaryAnalysisCache(sys_get_temp_dir() . '/phossil-test-' . uniqid()),
            ),
            ProcessMemoryMapCreator::create(),
            $binary_analysis_cache,
            new ProcExeReadlinkResolver(),
        );
        $memory_reader_for_finder = new MemoryReader();
        $integer_reader = new LittleEndianReader();
        $process_memory_map_creator = ProcessMemoryMapCreator::create();
        $binary_fingerprint_creator = new BinaryFingerprintCreator($memory_reader_for_finder);
        $tsrm_globals_resolver = new TsrmGlobalsResolver(
            $php_symbol_reader_creator,
            $integer_reader,
            $memory_reader_for_finder,
            $binary_analysis_cache,
            $process_memory_map_creator,
            $binary_fingerprint_creator,
        );
        $tsrm_ls_cache_finder = new PhpTsrmLsCacheFinder(
            $php_symbol_reader_creator,
            $tsrm_globals_resolver,
            $memory_reader_for_finder,
            $integer_reader,
            new Elf64Parser($integer_reader),
            new CatFileReader(),
            ProcessMemoryMapCreator::create(),
            new ContainerAwarePathResolver(),
            new ZendTypeReaderCreator(),
            $binary_analysis_cache,
            $binary_fingerprint_creator,
        );
        $php_globals_finder = new PhpGlobalsFinder(
            $php_symbol_reader_creator,
            $integer_reader,
            $memory_reader_for_finder,
            $tsrm_ls_cache_finder,
            $tsrm_globals_resolver,
            $binary_analysis_cache,
            $process_memory_map_creator,
            $binary_fingerprint_creator,
        );

        /** @var int $child_status['pid'] */
        $executor_globals_address = $php_globals_finder->findExecutorGlobals(
            new ProcessSpecifier($pid),
            new TargetPhpSettings(
                php_version: $php_version,
            )
        );
        $sapi_globals_address = $php_globals_finder->findSAPIGlobals(
            new ProcessSpecifier($pid),
            new TargetPhpSettings(
                php_version: $php_version,
            )
        );

        $call_trace = $executor_globals_reader->readCallTrace(
            $pid,
            $php_version,
            $executor_globals_address,
            $sapi_globals_address,
            PHP_INT_MAX,
            new TraceCache(),
        );
        $this->assertCount(3, $call_trace->call_frames);
        $this->assertSame(
            'fgets',
            $call_trace->call_frames[0]->getFullyQualifiedFunctionName()
        );
        $this->assertSame(
            '<internal>',
            $call_trace->call_frames[0]->file_name
        );
        $this->assertSame(
            null,
            $call_trace->call_frames[0]->opline
        );
        $this->assertSame(
            'A::wait',
            $call_trace->call_frames[1]->getFullyQualifiedFunctionName()
        );
        $this->assertSame(
            '/source',
            $call_trace->call_frames[1]->file_name
        );
        $this->assertSame(
            4,
            $call_trace->call_frames[1]->opline->lineno
        );
        $this->assertSame(
            '<main>',
            $call_trace->call_frames[2]->getFullyQualifiedFunctionName()
        );
        $this->assertSame(
            '/source',
            $call_trace->call_frames[2]->file_name
        );
        $this->assertSame(
            10,
            $call_trace->call_frames[2]->opline->lineno
        );
    }
}
