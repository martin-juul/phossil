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

namespace Phossil\Inspector\Daemon\Searcher\Worker;

use Mockery;
use Phossil\BaseTestCase;
use Phossil\Inspector\Daemon\Dispatcher\TargetProcessDescriptor;
use Phossil\Inspector\Daemon\Searcher\Protocol\Message\TargetPhpSettingsMessage;
use Phossil\Inspector\Daemon\Searcher\Protocol\Message\UpdateTargetProcessMessage;
use Phossil\Inspector\Daemon\Dispatcher\TargetProcessList;
use Phossil\Inspector\Daemon\Searcher\Protocol\PhpSearcherWorkerProtocolInterface;
use Phossil\Inspector\Settings\TargetPhpSettings\TargetPhpSettings;
use Phossil\Lib\Elf\Process\BinaryAnalysisCache;
use Phossil\Lib\Loop\LoopCondition\OnlyOnceCondition;
use Phossil\Lib\PhpInternals\ZendTypeReader;
use Phossil\Lib\Process\ProcFileSystem\ThreadEnumerator;
use Phossil\Lib\Process\Search\ProcessSearcherInterface;

class PhpSearcherEntryPointTest extends BaseTestCase
{
    public function testRun()
    {
        $target_php_settings = new TargetPhpSettingsMessage(
            'regex_to_search_process',
            new TargetPhpSettings(),
            getmypid(),
        );
        $protcol = Mockery::mock(PhpSearcherWorkerProtocolInterface::class);
        $protcol->expects()->receiveTargetPhpSettings()->andReturns($target_php_settings)->once();
        $protcol->shouldReceive('sendUpdateTargetProcess')
            ->withArgs(
                function (UpdateTargetProcessMessage $message) {
                    $diff = $message->target_process_list->getDiff(
                        new TargetProcessList(
                            new TargetProcessDescriptor(1, 0, 0, ZendTypeReader::V80),
                            new TargetProcessDescriptor(2, 0, 0, ZendTypeReader::V80),
                            new TargetProcessDescriptor(3, 0, 0, ZendTypeReader::V80),
                        )
                    )->getArray();
                    $this->assertSame([], $diff);
                    return true;
                }
            )
            ->once();
        $process_searcher = Mockery::mock(ProcessSearcherInterface::class);
        $process_searcher->expects()->searchByRegex('regex_to_search_process', null);
        $process_descriptor_retriever = Mockery::mock(ProcessDescriptorRetriever::class);

        $entry_point = new PhpSearcherEntryPoint(
            $protcol,
            $process_searcher,
            $process_descriptor_retriever,
            new ThreadEnumerator(),
            new BinaryAnalysisCache(sys_get_temp_dir() . '/phossil-test-' . uniqid()),
            new OnlyOnceCondition(),
        );

        $entry_point->run();
    }
}
