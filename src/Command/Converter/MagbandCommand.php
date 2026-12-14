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

use Phossil\Converter\Magband\MagbandWriter;
use Phossil\Converter\TraceInputReader;
use Phossil\Command\DockerProfile;
use Phossil\Command\PhossilCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

final class MagbandCommand extends PhossilCommand
{
    #[\Override]
    public static function getDockerProfile(): DockerProfile
    {
        return DockerProfile::Minimal;
    }

    #[\Override]
    public function configure(): void
    {
        $this->setName('converter:magband')
            ->setAliases(['converter:rbt'])
            ->setDescription('convert traces to magband binary format (auto-detects magband or phpspy input)')
            ->addOption(
                'sampling-period',
                null,
                InputOption::VALUE_REQUIRED,
                'Sampling period in microseconds',
                '10000',
            )
            ->addOption(
                'magband-timestamps',
                null,
                InputOption::VALUE_REQUIRED,
                'Timestamp mode: none or delta',
                'none',
            )
            ->addOption(
                'compress',
                null,
                InputOption::VALUE_NONE,
                'Gzip-compress the output (.magband.gz)',
            )
            ->addMemoryLimitOption()
        ;
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->applyMemoryLimit($input, $output);
        $sampling_period = (int)$input->getOption('sampling-period');
        $has_timestamps = $input->getOption('magband-timestamps') === 'delta';
        $compress = (bool)$input->getOption('compress');

        $reader = new TraceInputReader();

        if ($compress) {
            // Write to temp (spills to disk if large), then gzip to stdout
            $buffer = fopen('php://temp', 'r+');
            assert($buffer !== false);
            $writer = new MagbandWriter($buffer, $sampling_period, $has_timestamps);
        } else {
            $buffer = null;
            $writer = new MagbandWriter(STDOUT, $sampling_period, $has_timestamps);
        }

        $writer->writeHeader();
        foreach ($reader->read(STDIN) as $trace) {
            $writer->writeTrace($trace);
        }
        $writer->writeCheckpoint();
        $writer->writeSegmentEnd();

        if ($buffer !== null) {
            rewind($buffer);
            $raw = stream_get_contents($buffer);
            fclose($buffer);
            assert($raw !== false);
            $compressed = gzencode($raw);
            if ($compressed === false) {
                throw new \RuntimeException('Failed to gzip-compress magband output');
            }
            fwrite(STDOUT, $compressed);
        }

        return 0;
    }
}
