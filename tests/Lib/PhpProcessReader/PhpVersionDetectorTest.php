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

namespace Phossil\Lib\PhpProcessReader;

use Phossil\BaseTestCase;
use Phossil\Lib\PhpProcessReader\MainExecutable\ProcExeReadlinkResolver;
use Phossil\Inspector\Settings\TargetPhpSettings\TargetPhpSettings;
use Phossil\Lib\ByteStream\IntegerByteSequence\LittleEndianReader;
use Phossil\Lib\Elf\Parser\Elf64Parser;
use Phossil\Lib\Elf\Process\LinkMapLoader;
use Phossil\Lib\Elf\Process\PerBinarySymbolCacheRetriever;
use Phossil\Lib\Elf\Process\ProcessModuleSymbolReaderCreator;
use Phossil\Lib\Elf\SymbolResolver\Elf64SymbolResolverCreator;
use Phossil\Lib\Elf\Process\BinaryAnalysisCache;
use Phossil\Lib\Elf\Process\BinaryFingerprintCreator;
use Phossil\Lib\File\CatFileReader;
use Phossil\Lib\File\PathResolver\ContainerAwarePathResolver;
use Phossil\Lib\PhpInternals\ZendTypeReaderCreator;
use Phossil\Lib\Process\MemoryMap\ProcessMemoryMapCreator;
use Phossil\Lib\Process\MemoryReader\MemoryReader;
use Phossil\Lib\Process\ProcessSpecifier;

class PhpVersionDetectorTest extends BaseTestCase
{
    /** @var resource|false */
    private $child;

    public function testDetectVersion()
    {
        $memory_reader = new MemoryReader();
        $this->child = proc_open(
            [
                PHP_BINARY,
                '-r',
                'fputs(STDOUT, "a\n");fgets(STDIN);'
            ],
            [
                ['pipe', 'r'],
                ['pipe', 'w'],
                ['pipe', 'w']
            ],
            $pipes
        );

        fgets($pipes[1]);
        $child_status = proc_get_status($this->child);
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
        $memory_reader = new MemoryReader();
        $process_memory_map_creator = ProcessMemoryMapCreator::create();
        $binary_fingerprint_creator = new BinaryFingerprintCreator($memory_reader);
        $tsrm_globals_resolver = new TsrmGlobalsResolver(
            $php_symbol_reader_creator,
            new LittleEndianReader(),
            $memory_reader,
            $binary_analysis_cache,
            $process_memory_map_creator,
            $binary_fingerprint_creator,
        );
        $integer_reader = new LittleEndianReader();
        $tsrm_ls_cache_finder = new PhpTsrmLsCacheFinder(
            $php_symbol_reader_creator,
            $tsrm_globals_resolver,
            $memory_reader,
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
            $memory_reader,
            $tsrm_ls_cache_finder,
            $tsrm_globals_resolver,
            $binary_analysis_cache,
            $process_memory_map_creator,
            $binary_fingerprint_creator,
        );
        $module_registry_address = $php_globals_finder->findModuleRegistry(
            new ProcessSpecifier($child_status['pid']),
            new TargetPhpSettings()
        );
        $php_version_detector = new PhpVersionDetector(
            $php_globals_finder,
            $memory_reader,
            new ZendTypeReaderCreator(),
            $binary_analysis_cache,
            $process_memory_map_creator,
            $binary_fingerprint_creator,
        );
        $version = $php_version_detector->detectPhpVersion(
            $child_status['pid'],
            $module_registry_address,
        );
        $expected_version = join(
            '',
            [
                'v',
                PHP_MAJOR_VERSION,
                PHP_MINOR_VERSION,
            ]
        );
        $this->assertSame($expected_version, $version);
    }
}
