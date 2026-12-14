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

namespace Phossil\Command\Converter;

use Phossil\Converter\Speedscope\Settings\SpeedscopeConverterSettingsFromConsoleInput;
use Phossil\Converter\Speedscope\SpeedscopeConverter;
use Phossil\Converter\TraceInputReader;
use Phossil\Command\DockerProfile;
use Phossil\Command\PhossilCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class SpeedscopeCommand extends PhossilCommand
{
    #[\Override]
    public static function getDockerProfile(): DockerProfile
    {
        return DockerProfile::Minimal;
    }

    public function __construct(
        private SpeedscopeConverter $speedscope_converter,
        private SpeedscopeConverterSettingsFromConsoleInput $settings_from_console_input,
    ) {
        parent::__construct();
    }

    #[\Override]
    public function configure(): void
    {
        $this->setName('converter:speedscope')
            ->setDescription('convert traces to the speedscope file format (auto-detects magband or phpspy input)')
        ;
        $this->settings_from_console_input->setOptions($this);
        $this->addMemoryLimitOption();
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->applyMemoryLimit($input, $output);
        $settings = $this->settings_from_console_input->createSettings($input);
        $reader = new TraceInputReader();

        $encoded = \json_encode(
            $this->speedscope_converter->collectFrames(
                $reader->read(STDIN),
                $settings,
            ),
            JSON_THROW_ON_ERROR | $settings->utf8_error_handling_type->toFlag(),
        );
        if ($encoded === false) {
            throw new \RuntimeException('Failed to encode JSON');
        }
        $output->write($encoded);
        return 0;
    }
}
