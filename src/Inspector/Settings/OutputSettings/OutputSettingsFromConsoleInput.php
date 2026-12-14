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

namespace Phossil\Inspector\Settings\OutputSettings;

use Noodlehaus\Config;
use PhpCast\NullableCast;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;

final class OutputSettingsFromConsoleInput
{
    public function __construct(
        private Config $config
    ) {
    }

    /** @codeCoverageIgnore */
    public function setOptions(Command $command): void
    {
        $command
            ->addOption(
                'output-format',
                'f',
                InputOption::VALUE_OPTIONAL,
                'output format (template:phpspy|template:phpspy_with_opcode|template:json_lines|magband|magband-bundled).'
                . ' Default: when -o ends with .magband, magband is selected; otherwise the configured template (phpspy).'
            )
            ->addOption(
                'template',
                't',
                InputOption::VALUE_OPTIONAL,
                '[deprecated: use --output-format=template:{name}] template name'
            )
            ->addOption(
                'output',
                'o',
                InputOption::VALUE_REQUIRED,
                'path to write output from this tool (default: stdout)'
            )
            ->addOption(
                'magband-timestamps',
                null,
                InputOption::VALUE_REQUIRED,
                'timestamp mode for magband format: none (compact, default) or delta (with timestamps)',
                'none',
            )
            ->addOption(
                'magband-compress',
                null,
                InputOption::VALUE_NONE,
                'Gzip-compress completed magband segments (daemon per-worker mode)',
            )
        ;
    }

    public function createSettings(InputInterface $input): OutputSettings
    {
        $output_format = NullableCast::toString($input->getOption('output-format'));

        // Legacy format names from before the magband rename.
        if ($output_format === 'rbt' || $output_format === 'rbt-bundled') {
            $output_format = $output_format === 'rbt' ? 'magband' : 'magband-bundled';
        }

        // --template is a backward-compatible alias for --output-format=template:{name}
        if ($output_format === null) {
            $template = NullableCast::toString($input->getOption('template'));
            if ($template !== null) {
                $output_format = 'template:' . $template;
            }
        }

        $output_path = $input->getOption('output');
        if (!is_null($output_path) and !is_string($output_path)) {
            throw OutputSettingsException::create(
                OutputSettingsException::OUTPUT_IS_NOT_STRING
            );
        }

        if ($output_format === null && is_string($output_path)) {
            $lower_path = strtolower($output_path);
            if (str_ends_with($lower_path, '.magband') || str_ends_with($lower_path, '.rbt')) {
                $output_format = 'magband';
            }
        }

        if ($output_format === null) {
            $default_template = NullableCast::toString($this->config->get('output.template.default'));
            if ($default_template !== null) {
                $output_format = 'template:' . $default_template;
            } else {
                throw OutputSettingsException::create(
                    OutputSettingsException::TEMPLATE_NOT_SPECIFIED
                );
            }
        }

        /** @var string $magband_timestamps */
        $magband_timestamps = $input->getOption('magband-timestamps');

        $magband_compress = (bool)$input->getOption('magband-compress');

        return new OutputSettings(
            $output_format,
            $output_path,
            $magband_timestamps,
            $magband_compress,
        );
    }
}
