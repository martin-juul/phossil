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

use Phossil\Converter\Magband\PprofEncoder;
use Phossil\Converter\TraceInputReader;
use Phossil\Command\DockerProfile;
use Phossil\Command\PhossilCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class PprofCommand extends PhossilCommand
{
    #[\Override]
    public static function getDockerProfile(): DockerProfile
    {
        return DockerProfile::Minimal;
    }

    #[\Override]
    public function configure(): void
    {
        $this->setName('converter:pprof')
            ->setDescription('convert traces to pprof protobuf (auto-detects magband or phpspy input)')
            ->addMemoryLimitOption()
        ;
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->applyMemoryLimit($input, $output);
        $reader = new TraceInputReader();
        $encoder = new PprofEncoder();

        $pprof_data = $encoder->encode(
            $reader->read(STDIN),
            function () use ($reader): int {
                $period = $reader->getBinaryReader()?->getSamplingPeriodUs();
                return ($period !== null && $period > 0) ? $period : 10000;
            },
        );

        $compressed = gzencode($pprof_data);
        if ($compressed === false) {
            throw new \RuntimeException('Failed to gzip-compress pprof data');
        }

        fwrite(STDOUT, $compressed);

        return 0;
    }
}
