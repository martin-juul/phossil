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

namespace Phossil\Inspector\Watch;

use PHPUnit\Framework\Attributes\DataProviderExternal;
use Phossil\Lib\PhpProcessReader\MainExecutable\ProcExeReadlinkResolver;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\PreserveGlobalState;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Phossil\BaseTestCase;
use Phossil\Inspector\Settings\TargetPhpSettings\TargetPhpSettings;
use Phossil\Lib\ByteStream\IntegerByteSequence\LittleEndianReader;
use Phossil\Lib\Elf\Parser\Elf64Parser;
use Phossil\Lib\Elf\Process\BinaryAnalysisCache;
use Phossil\Lib\Elf\Process\BinaryFingerprintCreator;
use Phossil\Lib\Elf\Process\LinkMapLoader;
use Phossil\Lib\Elf\Process\PerBinarySymbolCacheRetriever;
use Phossil\Lib\Elf\Process\ProcessModuleSymbolReaderCreator;
use Phossil\Lib\Elf\SymbolResolver\Elf64SymbolResolverCreator;
use Phossil\Lib\File\CatFileReader;
use Phossil\Lib\File\PathResolver\ContainerAwarePathResolver;
use Phossil\Lib\PhpInternals\ZendTypeReaderCreator;
use Phossil\Lib\PhpProcessReader\PhpGlobalsFinder;
use Phossil\Lib\PhpProcessReader\PhpSymbolReaderCreator;
use Phossil\Lib\PhpProcessReader\PhpTsrmLsCacheFinder;
use Phossil\Lib\PhpProcessReader\PhpZendMemoryManagerChunkFinder;
use Phossil\Lib\PhpProcessReader\TsrmGlobalsResolver;
use Phossil\Lib\Process\MemoryMap\ProcessMemoryMapCreator;
use Phossil\Lib\Process\MemoryReader\MemoryReader;
use Phossil\Lib\Process\ProcessSpecifier;
use Phossil\TargetPhpVmProvider;

#[Group('target-version')]
#[RunTestsInSeparateProcesses]
#[PreserveGlobalState(false)]
class HeapStatsReaderTest extends BaseTestCase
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
    public function testReadHeapStats(
        string $php_version,
        string $docker_image_name,
    ): void {
        $memory_reader = new MemoryReader();
        $zend_type_reader_creator = new ZendTypeReaderCreator();

        $target_script = <<<'CODE'
            <?php
            $data = str_repeat("x", 1024 * 1024); // ~1MB
            fputs(STDOUT, "ready\n");
            fgets(STDIN);
            CODE;

        $pipes = [];
        [$this->child, $pid] = TargetPhpVmProvider::runScriptViaContainer(
            $docker_image_name,
            $target_script,
            $pipes,
        );

        [$ready, $seen] = TargetPhpVmProvider::waitForMarkerLine($pipes[1], 'ready');
        $this->assertTrue($ready, "child did not print 'ready'. Got: " . var_export($seen, true));
        $child_status = proc_get_status($this->child);
        $this->assertSame(true, $child_status['running']);

        $integer_reader = new LittleEndianReader();
        $binary_analysis_cache = new BinaryAnalysisCache(
            sys_get_temp_dir() . '/phossil-test-' . uniqid(),
        );
        $process_memory_map_creator = ProcessMemoryMapCreator::create();
        $memory_reader_for_finder = new MemoryReader();
        $binary_fingerprint_creator = new BinaryFingerprintCreator(
            $memory_reader_for_finder,
        );
        $php_symbol_reader_creator = new PhpSymbolReaderCreator(
            new ProcessModuleSymbolReaderCreator(
                new Elf64SymbolResolverCreator(
                    new CatFileReader(),
                    new Elf64Parser($integer_reader),
                ),
                $memory_reader,
                new PerBinarySymbolCacheRetriever(),
                $integer_reader,
                new LinkMapLoader($memory_reader, $integer_reader),
                new ContainerAwarePathResolver(),
                $binary_analysis_cache,
            ),
            $process_memory_map_creator,
            $binary_analysis_cache,
            new ProcExeReadlinkResolver(),
        );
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
            $zend_type_reader_creator,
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

        $process_specifier = new ProcessSpecifier($pid);
        $target_php_settings = new TargetPhpSettings(
            php_version: $php_version,
        );

        $eg_address = $php_globals_finder->findExecutorGlobals(
            $process_specifier,
            $target_php_settings,
        );

        // Now test HeapStatsReader
        $chunk_finder = new PhpZendMemoryManagerChunkFinder(
            $process_memory_map_creator,
            $zend_type_reader_creator,
        );
        $heap_stats_reader = new HeapStatsReader(
            $chunk_finder,
            $memory_reader,
            $zend_type_reader_creator,
        );

        $stats = $heap_stats_reader->read(
            $process_specifier,
            $target_php_settings,
            $eg_address,
        );

        // Target allocated ~1MB via str_repeat, so heap should be > 1MB
        $this->assertGreaterThan(
            1024 * 1024,
            $stats->size,
            'Heap size should be > 1MB after allocating 1MB string',
        );
        $this->assertGreaterThan(0, $stats->real_size);
        $this->assertGreaterThanOrEqual($stats->size, $stats->peak);
        // memory_limit is typically -1 (unlimited) or a large value
        $this->assertNotSame(0, $stats->limit);

        // Test hasException — target is not throwing, so false
        $has_exception = $heap_stats_reader->hasException(
            $process_specifier,
            $target_php_settings,
            $eg_address,
        );
        $this->assertFalse($has_exception);
    }
}
