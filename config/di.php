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

use DI\Container;
use Monolog\Formatter\JsonFormatter;
use Monolog\Handler\StreamHandler;
use Monolog\Logger;
use Noodlehaus\Config;
use Psr\Log\LogLevel;
use Phossil\Inspector\Daemon\Reader\Worker\PhpReaderTraceLoop;
use Phossil\Inspector\Daemon\Reader\Worker\PhpReaderTraceLoopInterface;
use Phossil\Inspector\Output\TraceFormatter\Templated\TemplatePathResolver;
use Phossil\Inspector\Output\TraceFormatter\Templated\TemplatePathResolverInterface;
use Phossil\Inspector\Watch\HeapStatsReader;
use Phossil\Inspector\Watch\VariableReader;
use Phossil\Inspector\Watch\VariableReaderInterface;
use Phossil\Lib\Amphp\ContextCreator;
use Phossil\Lib\Amphp\ContextCreatorInterface;
use Phossil\Lib\ByteStream\IntegerByteSequence\IntegerByteSequenceReader;
use Phossil\Lib\ByteStream\IntegerByteSequence\LittleEndianReader;
use Phossil\Lib\Elf\Process\BinaryFingerprintCreator;
use Phossil\Lib\Elf\Process\ProcessModuleSymbolReaderCreator;
use Phossil\Lib\Elf\Process\ProcessModuleSymbolReaderCreatorInterface;
use Phossil\Lib\Elf\SymbolResolver\Elf64SymbolResolverCreator;
use Phossil\Lib\Elf\SymbolResolver\SymbolResolverCreatorInterface;
use Phossil\Lib\File\FileReaderInterface;
use Phossil\Lib\File\NativeFileReader;
use Phossil\Lib\File\PathResolver\ContainerAwarePathResolver;
use Phossil\Lib\File\PathResolver\ProcessPathResolver;
use Phossil\Lib\PhpProcessReader\MainExecutable\MainExecutablePathResolver;
use Phossil\Lib\PhpProcessReader\MainExecutable\ProcExeReadlinkResolver;
use Phossil\Lib\Directory\AppDirectory;
use Phossil\Lib\Elf\Process\BinaryAnalysisCache;
use Phossil\Lib\Libc\Sys\Ptrace\Ptrace;
use Phossil\Lib\Libc\Sys\Ptrace\PtraceAarch64;
use Phossil\Lib\Libc\Sys\Ptrace\PtraceX64;
use Phossil\Lib\System\Architecture;
use Phossil\Lib\Log\StateCollector\CallerStateCollector;
use Phossil\Lib\Log\StateCollector\GroupedStateCollector;
use Phossil\Lib\Log\StateCollector\ProcessStateCollector;
use Phossil\Lib\Log\StateCollector\StateCollector;
use Phossil\Lib\PhpInternals\ZendTypeReader;
use Phossil\Lib\Process\MemoryMap\ProcessMemoryMapCreator;
use Phossil\Lib\Process\MemoryMap\ProcessMemoryMapCreatorInterface;
use Phossil\Lib\Process\MemoryReader\BufferedMemoryReader;
use Phossil\Lib\Process\MemoryReader\MemoryReader;
use Phossil\Lib\Process\MemoryReader\MemoryReaderInterface;
use Phossil\Lib\Process\Search\ProcessSearcher;
use Phossil\Lib\Process\Search\ProcessSearcherInterface;
use Psr\Log\LoggerInterface;

use function DI\autowire;

return [
    MemoryReaderInterface::class => function () {
        return new BufferedMemoryReader(new MemoryReader());
    },
    ProcessMemoryMapCreatorInterface::class => autowire(ProcessMemoryMapCreator::class),
    ProcessModuleSymbolReaderCreatorInterface::class => autowire(ProcessModuleSymbolReaderCreator::class),
    ProcessPathResolver::class => autowire(ContainerAwarePathResolver::class),
    MainExecutablePathResolver::class => autowire(ProcExeReadlinkResolver::class),
    ZendTypeReader::class => function () {
        return new ZendTypeReader(ZendTypeReader::V80);
    },
    SymbolResolverCreatorInterface::class => autowire(Elf64SymbolResolverCreator::class),
    FileReaderInterface::class => autowire(NativeFileReader::class),
    IntegerByteSequenceReader::class => autowire(LittleEndianReader::class),
    ContextCreator::class => autowire()
        ->constructorParameter('di_config_file', __DIR__ . '/di.php'),
    ContextCreatorInterface::class => autowire(ContextCreator::class)
        ->constructorParameter('di_config_file', __DIR__ . '/di.php'),
    PhpReaderTraceLoopInterface::class => autowire(PhpReaderTraceLoop::class),
    ProcessSearcherInterface::class => autowire(ProcessSearcher::class),
    Config::class => fn () => AppDirectory::loadConfig(__DIR__ . '/config.php'),
    TemplatePathResolverInterface::class => autowire(TemplatePathResolver::class),
    VariableReader::class => autowire()
        ->constructorParameter('heap_stats_reader', autowire(HeapStatsReader::class)),
    VariableReaderInterface::class => autowire(VariableReader::class)
        ->constructorParameter('heap_stats_reader', autowire(HeapStatsReader::class)),
    StateCollector::class => function (Container $container) {
        $collectors = [];
        $collectors[] = $container->make(ProcessStateCollector::class);
        $collectors[] = $container->make(CallerStateCollector::class);
        return new GroupedStateCollector(...$collectors);
    },
    LoggerInterface::class => function (Config $config) {
        $logger = new Logger('default');
        $path = $config->get('log.path.default');
        assert(is_string($path));
        AppDirectory::ensureDirectoryExists(dirname($path));
        /** @var LogLevel::* $log_level */
        $log_level = $config->get('log.level');
        $handler = new StreamHandler(
            $path,
            Logger::toMonologLevel($log_level),
        );
        $handler->setFormatter(new JsonFormatter());
        $logger->pushHandler($handler);
        return $logger;
    },
    BinaryFingerprintCreator::class => autowire(),
    BinaryAnalysisCache::class => fn () => new BinaryAnalysisCache(
        AppDirectory::getCacheDir() . '/binary-analysis'
    ),
    Ptrace::class => function () {
        return match (Architecture::detect()) {
            Architecture::X86_64 => new PtraceX64(),
            Architecture::AARCH64 => new PtraceAarch64(),
        };
    },
    Phossil\Lib\Dwarf\NativeTraceCollector::class => autowire(),
    Phossil\Command\Inspector\GetTraceCommand::class => autowire()
        ->constructorParameter(
            'native_trace_collector',
            DI\get(Phossil\Lib\Dwarf\NativeTraceCollector::class),
        ),
];
