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

use Phossil\Converter\Callgrind\Profile;
use Phossil\Converter\TraceInputReader;
use Phossil\Command\DockerProfile;
use Phossil\Command\PhossilCommand;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

final class CallgrindCommand extends PhossilCommand
{
    #[\Override]
    public static function getDockerProfile(): DockerProfile
    {
        return DockerProfile::Minimal;
    }

    #[\Override]
    public function configure(): void
    {
        $this->setName('converter:callgrind')
            ->setDescription('convert traces to the callgrind file format (auto-detects magband or phpspy input)')
            ->addMemoryLimitOption()
        ;
    }

    #[\Override]
    public function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->applyMemoryLimit($input, $output);
        $reader = new TraceInputReader();
        $output->writeln('# format callgrind');
        $output->writeln('events: Samples');
        $output->writeln('');

        $profile = new Profile();
        foreach ($reader->read(STDIN) as $trace) {
            $profile->addTrace($trace);
        }
        foreach ($profile->functions as $function) {
            $output->writeln('fl=' . $function->file_name);
            $output->writeln('fn=' . $function->function_name);
            foreach ($function->lineno_samples as $lineno => $samples) {
                $output->writeln($lineno . ' ' . $samples);
            }
            foreach ($function->calls as $call) {
                $output->writeln('cfl=' . $call->callee->file_name);
                $output->writeln('cfn=' . $call->callee->function_name);
                $output->writeln('calls=-1 -1');
                $output->writeln($call->caller_lineno . ' ' . $call->samples);
            }
            $output->writeln('');
        }
        return 0;
    }
}
