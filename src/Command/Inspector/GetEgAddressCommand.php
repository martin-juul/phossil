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

use Phossil\Inspector\RetryingLoopProvider;
use Phossil\Inspector\Settings\InspectorSettingsException;
use Phossil\Inspector\Settings\TargetPhpSettings\TargetPhpSettingsFromConsoleInput;
use Phossil\Inspector\Settings\TargetProcessSettings\TargetProcessSettingsFromConsoleInput;
use Phossil\Inspector\TargetProcess\TargetProcessResolver;
use Phossil\Lib\Elf\Parser\ElfParserException;
use Phossil\Lib\Elf\Process\BinaryAnalysisCache;
use Phossil\Lib\Elf\Tls\TlsFinderException;
use Phossil\Lib\PhpProcessReader\PhpGlobalsFinder;
use Phossil\Lib\PhpProcessReader\PhpVersionDetector;
use Phossil\Lib\Process\MemoryReader\MemoryReaderException;
use Phossil\Lib\Elf\Process\ProcessSymbolReaderException;
use Phossil\Command\DockerProfile;
use Phossil\Command\PhossilCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

use function dechex;
use function sprintf;

final class GetEgAddressCommand extends PhossilCommand
{
    #[\Override]
    public static function getDockerProfile(): DockerProfile
    {
        return DockerProfile::Full;
    }

    public function __construct(
        private PhpGlobalsFinder $php_globals_finder,
        private TargetPhpSettingsFromConsoleInput $target_php_settings_from_console_input,
        private TargetProcessSettingsFromConsoleInput $target_process_settings_from_console_input,
        private TargetProcessResolver $target_process_resolver,
        private PhpVersionDetector $php_version_detector,
        private RetryingLoopProvider $retrying_loop_provider,
        private BinaryAnalysisCache $binary_analysis_cache,
    ) {
        parent::__construct();
    }

    #[\Override]
    public function configure(): void
    {
        $this->setName('inspector:eg_address')
            ->setDescription('get EG address from a target process or thread')
        ;
        $this->target_process_settings_from_console_input->setOptions($this);
        $this->target_php_settings_from_console_input->setOptions($this);
        $this->addOption('no-cache', null, InputOption::VALUE_NONE, 'disable the binary analysis cache');
        $this->addMemoryLimitOption();
    }

    /**
     * @throws MemoryReaderException
     * @throws ProcessSymbolReaderException
     * @throws ElfParserException
     * @throws TlsFinderException
     * @throws InspectorSettingsException
     */
    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->applyMemoryLimit($input, $output);
        if ($input->getOption('no-cache')) {
            $this->binary_analysis_cache->disable();
        }
        $target_php_settings = $this->target_php_settings_from_console_input->createSettings($input);
        $target_process_settings = $this->target_process_settings_from_console_input->createSettings($input);

        $process_specifier = $this->target_process_resolver->resolve($target_process_settings);

        $target_php_settings_version_decided = $this->php_version_detector->decidePhpVersion(
            $process_specifier,
            $target_php_settings
        );

        // see the comment at GetTraceCommand::execute()
        $eg_address = $this->retrying_loop_provider->do(
            try: fn () => $this->php_globals_finder->findExecutorGlobals(
                $process_specifier,
                $target_php_settings_version_decided
            ),
            retry_on: [\Throwable::class],
            max_retry: 10,
            interval_on_retry_ns: 1000 * 1000 * 10,
        );

        $output->writeln(
            sprintf(
                '0x%s',
                dechex($eg_address)
            )
        );

        return 0;
    }
}
