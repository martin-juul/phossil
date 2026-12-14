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

namespace Phossil\Lib\Process\Exec;

use Hamcrest\Type\IsCallable;
use Phossil\BaseTestCase;
use Phossil\Lib\Libc\Errno\Errno;
use Phossil\Lib\Libc\Sys\Ptrace\PtraceX64;
use Phossil\Lib\Libc\Unistd\Execvp;
use Phossil\Lib\Process\Exec\Internal\Pcntl;
use Phossil\Lib\Process\ProcessStopper\ProcessStopper;
use Phossil\Lib\System\OnShutdown;

class TraceeExecutorTest extends BaseTestCase
{
    public function testExecute()
    {
        $on_shutdown = \Mockery::mock(OnShutdown::class);
        $on_shutdown->expects()->register(new IsCallable());
        $executor = new TraceeExecutor(
            new Pcntl(),
            new PtraceX64(),
            new Execvp(),
            new Errno(),
            $on_shutdown
        );

        $stopper = new ProcessStopper(
            new PtraceX64(),
            new Errno(),
        );
        $pid = $executor->execute('ls', []);
        self::assertSame(true, $stopper->stop($pid));
        posix_kill($pid, SIGKILL);
    }
}
