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

namespace Phossil\Command\Inspector;

use PhpCast\NullableCast;
use Phossil\Inspector\CoreDumpReader\CoreDumpReaderFactory;
use Phossil\Inspector\Settings\MemoryProfilerSettings\MemoryProfilerSettingsFromConsoleInput;
use Phossil\Inspector\Settings\TargetPhpSettings\TargetPhpSettingsFromConsoleInput;
use Phossil\Inspector\Settings\TargetProcessSettings\TargetProcessSettingsFromConsoleInput;
use Phossil\Lib\Log\Log;
use Phossil\Lib\Elf\Process\BinaryAnalysisCache;
use Phossil\Lib\PhpProcessReader\PhpGlobalsFinder;
use Phossil\Lib\PhpProcessReader\PhpMemoryReader\LocationTypeAnalyzer\LocationTypeAnalyzer;
use Phossil\Lib\PhpProcessReader\PhpMemoryReader\MemoryLocationsCollector;
use Phossil\Lib\PhpProcessReader\PhpMemoryReader\ObjectClassAnalyzer\ObjectClassAnalyzer;
use Phossil\Lib\PhpProcessReader\PhpMemoryReader\RegionAnalyzer\RegionAnalyzer;
use Phossil\Lib\PhpProcessReader\PhpVersionDetector;
use Phossil\Lib\Process\ProcessSpecifier;
use Phossil\PhossilProfiler;
use Phossil\Command\DockerProfile;
use Phossil\Command\PhossilCommand;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

final class CoreDumpCommand extends PhossilCommand
{
    #[\Override]
    public static function getDockerProfile(): DockerProfile
    {
        return DockerProfile::Full;
    }

    public function __construct(
        private MemoryProfilerSettingsFromConsoleInput $memory_profiler_settings_from_console_input,
        private TargetPhpSettingsFromConsoleInput $target_php_settings_from_console_input,
        private CoreDumpReaderFactory $core_dump_reader_factory,
        private BinaryAnalysisCache $binary_analysis_cache,
    ) {
        parent::__construct();
    }

    #[\Override]
    public function configure(): void
    {
        $this->setName('inspector:coredump')
            ->setDescription('get memory usage from a core dump file')
        ;
        $this->memory_profiler_settings_from_console_input->setOptions($this, include_stop_process: false);
        $this->target_php_settings_from_console_input->setOptions($this);
        $this->addOption(
            'pid',
            'p',
            InputOption::VALUE_REQUIRED,
            'process id'
        );
        $this->addArgument(
            'core-file',
            InputArgument::REQUIRED,
            'path to the core file'
        );
        $this->addOption(
            'dependency-root',
            'r',
            InputOption::VALUE_REQUIRED,
            'dependency root directory'
        );
        $this->addOption('no-cache', null, InputOption::VALUE_NONE, 'disable the binary analysis cache');
        $this->addMemoryLimitOption();
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->applyMemoryLimit($input, $output);
        if ($input->getOption('no-cache')) {
            $this->binary_analysis_cache->disable();
        }
        Log::info('start core-dump command');
        $memory_profiler_settings = $this->memory_profiler_settings_from_console_input->createSettings($input);
        $target_php_settings = $this->target_php_settings_from_console_input->createSettings($input);
        $pid = NullableCast::toInt($input->getOption('pid'));
        if (is_null($pid)) {
            throw new \RuntimeException('pid is not specified');
        }
        $core_file = NullableCast::toString($input->getArgument('core-file'));
        if (is_null($core_file)) {
            throw new \RuntimeException('core-file is not specified');
        }
        $path_mapping = [];
        $dependency_root = NullableCast::toString($input->getOption('dependency-root'));
        if (!is_null($dependency_root)) {
            $path_mapping['/'] = $dependency_root;
        }

        $core_dump_reader = $this->core_dump_reader_factory->createFromPath($core_file, $path_mapping);
        $core_dump_reader->read(
            $pid,
            $target_php_settings,
            $memory_profiler_settings
        );

        return 0;
    }
}
