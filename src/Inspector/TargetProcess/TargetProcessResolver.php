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

namespace Phossil\Inspector\TargetProcess;

use Phossil\Inspector\Settings\TargetProcessSettings\TargetProcessSettings;
use Phossil\Lib\Process\Exec\TraceeExecutor;
use Phossil\Lib\Process\ProcessSpecifier;

final class TargetProcessResolver
{
    public function __construct(
        private TraceeExecutor $tracee_executor,
    ) {
    }

    public function resolve(
        TargetProcessSettings $target_process_settings
    ): ProcessSpecifier {
        if (!is_null($target_process_settings->pid)) {
            return new ProcessSpecifier($target_process_settings->pid);
        }
        assert(!is_null($target_process_settings->command));
        $pid = $this->tracee_executor->execute(
            $target_process_settings->command,
            $target_process_settings->arguments,
            $target_process_settings->child_stdout,
            $target_process_settings->child_stderr,
        );
        return new ProcessSpecifier($pid);
    }
}
