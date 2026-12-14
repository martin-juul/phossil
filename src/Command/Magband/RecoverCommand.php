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

namespace Phossil\Command\Magband;

use Phossil\Converter\Magband\MagbandReader;
use Phossil\Converter\Magband\MagbandWriter;
use Phossil\Converter\StreamDecompressor;
use Phossil\Command\DockerProfile;
use Phossil\Command\PhossilCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;

final class RecoverCommand extends PhossilCommand
{
    #[\Override]
    public static function getDockerProfile(): DockerProfile
    {
        return DockerProfile::Minimal;
    }

    #[\Override]
    public function configure(): void
    {
        $this->setName('magband:recover')
            ->setAliases(['rbt:recover'])
            ->setDescription('recover samples from a corrupted or truncated magband file')
            ->addOption(
                'format',
                'f',
                InputOption::VALUE_REQUIRED,
                'Output format: magband (re-encoded binary trace) or phpspy (text)',
                'magband',
            )
            ->addMemoryLimitOption()
        ;
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->applyMemoryLimit($input, $output);
        /** @var string $format */
        $format = $input->getOption('format');
        $reader = new MagbandReader();
        $input_stream = StreamDecompressor::decompressIfNeeded(STDIN);

        $count = 0;
        if ($format === 'phpspy') {
            foreach ($reader->readWithRecovery($input_stream) as $sample) {
                foreach ($sample->trace->call_frames as $depth => $frame) {
                    $output->writeln(
                        $depth . ' '
                        . $frame->function_name . ' '
                        . $frame->file_name . ':' . $frame->lineno
                    );
                }
                $output->writeln('');
                $count++;
            }
        } else {
            // Always emit a valid (possibly empty) magband file. Lazily creating
            // the writer only when the first sample arrives leaves stdout as
            // zero bytes when nothing is recoverable, and the next
            // magband:analyze in the pipeline then bails with "Invalid magic".
            $writer = null;
            foreach ($reader->readWithRecovery($input_stream) as $sample) {
                if ($writer === null) {
                    $writer = new MagbandWriter(
                        STDOUT,
                        $reader->getSamplingPeriodUs() ?: 10000,
                        has_timestamps: true,
                    );
                    $writer->writeHeader();
                }
                $writer->writeTrace(
                    $sample->trace,
                    $sample->timestamp_delta_us ?? 0,
                );
                $count++;
            }
            if ($writer === null) {
                $writer = new MagbandWriter(
                    STDOUT,
                    $reader->getSamplingPeriodUs() ?: 10000,
                    has_timestamps: true,
                );
                $writer->writeHeader();
            }
            $writer->writeCheckpoint();
            $writer->writeSegmentEnd();
        }

        // Always go through STDERR explicitly. Routing via Symfony's
        // ConsoleOutputInterface::getErrorOutput() works in CLI today, but
        // any caller that wraps the command with a non-ConsoleOutputInterface
        // would silently drop the message — and a future change could just
        // as easily mix it into stdout, which would corrupt the binary
        // trace stream when --format=magband.
        fwrite(STDERR, "Recovered {$count} samples\n");

        return 0;
    }
}
