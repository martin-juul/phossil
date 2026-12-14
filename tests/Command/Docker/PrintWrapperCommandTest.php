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

namespace Phossil\Command\Docker;

use PHPUnit\Framework\TestCase;
use Phossil\Command\DockerProfile;
use Phossil\Command\PhossilCommand;
use Symfony\Component\Console\Application;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

class PrintWrapperCommandTest extends TestCase
{
    private function runWrapper(array $options = []): string
    {
        $app = new Application();
        $command = new PrintWrapperCommand();
        $app->addCommand($command);
        // Two fake commands to make the allowlist non-trivial.
        $minimalFake = new class ('fake:viewer') extends PhossilCommand {
            #[\Override]
            public static function getDockerProfile(): DockerProfile
            {
                return DockerProfile::Minimal;
            }
        };
        $fullFake = new class ('fake:attach') extends PhossilCommand {
            #[\Override]
            public static function getDockerProfile(): DockerProfile
            {
                return DockerProfile::Full;
            }
        };
        $app->addCommand($minimalFake);
        $app->addCommand($fullFake);

        $output = new BufferedOutput();
        $input = new ArrayInput($options + ['command' => 'docker:print-wrapper']);
        $input->setInteractive(false);
        $result = $command->run($input, $output);
        $this->assertSame(0, $result);
        return $output->fetch();
    }

    public function testFullProfileEmitsReliFunction(): void
    {
        $out = $this->runWrapper(['--profile' => 'full']);
        $this->assertStringContainsString('full profile', $out);
        $this->assertStringContainsString("phossil() {", $out);
        $this->assertStringContainsString('--cap-add=SYS_PTRACE', $out);
        $this->assertStringContainsString('--entrypoint /opt/phossil/php-ptrace/php', $out);
        $this->assertStringContainsString('--pid=host', $out);
        $this->assertStringContainsString('--network=host', $out);
        $this->assertStringContainsString('phossil_assert_scratch_safe()', $out);
        $this->assertStringContainsString('phossil/phossil:', $out);
        // XDG sub-paths the wrapper points -e env vars at must be
        // created up front so e.g. `inspector:sidecar`'s default
        // socket-path resolver finds $XDG_RUNTIME_DIR pointing at a
        // real directory.
        $this->assertStringContainsString(
            'mkdir -m 0700 -p "$scratch/runtime" "$scratch/state" "$scratch/cache"',
            $out,
        );
    }

    public function testFullProfileIsDefault(): void
    {
        $out = $this->runWrapper([]);
        $this->assertStringContainsString("phossil() {", $out);
        $this->assertStringContainsString('--cap-add=SYS_PTRACE', $out);
    }

    public function testMinimalProfileEmitsReliViewFunction(): void
    {
        $out = $this->runWrapper(['--profile' => 'minimal']);
        $this->assertStringContainsString('minimal profile', $out);
        $this->assertStringContainsString("phossil-view() {", $out);
        $this->assertStringContainsString('--read-only', $out);
        $this->assertStringContainsString('--tmpfs /tmp', $out);
        $this->assertStringNotContainsString('--cap-add=SYS_PTRACE', $out);
        $this->assertStringNotContainsString('--entrypoint', $out);
        $this->assertStringNotContainsString('--pid=host', $out);
        $this->assertStringNotContainsString('phossil_assert_scratch_safe', $out);
    }

    public function testMinimalProfileIncludesAllowlistFromPhossilCommands(): void
    {
        $out = $this->runWrapper(['--profile' => 'minimal']);
        // Minimal-classified fake should be listed, Full-classified should not.
        $this->assertStringContainsString('#   fake:viewer', $out);
        $this->assertStringContainsString('#   docker:print-wrapper', $out);
        $this->assertStringNotContainsString('#   fake:attach', $out);
    }

    public function testNameOverrideChangesFunctionName(): void
    {
        $out = $this->runWrapper(['--profile' => 'full', '--name' => 'myreli']);
        $this->assertStringContainsString("myreli() {", $out);
        $this->assertStringNotContainsString("\nreli() {", $out);
    }

    public function testImageOverrideChangesImageReference(): void
    {
        // Default profile is full, which overrides --entrypoint and so has
        // to re-supply the absolute phossil script path after the image.
        // Absolute (not bare `phossil`) so `-w "$PWD"` does not point PHP at
        // a host CWD that has no `phossil` next to it.
        $out = $this->runWrapper(['--image' => 'myreg/phossil:custom']);
        $this->assertStringContainsString('myreg/phossil:custom /app/phossil "$@"', $out);
    }

    public function testMinimalProfileImageOverridePassesArgsToEntrypoint(): void
    {
        // Minimal profile keeps the image's `php /app/phossil` ENTRYPOINT, so
        // user-supplied args go straight after the image reference with no
        // extra script-path token in front.
        $out = $this->runWrapper([
            '--profile' => 'minimal',
            '--image' => 'myreg/phossil:custom',
        ]);
        $this->assertStringContainsString('myreg/phossil:custom "$@"', $out);
        $this->assertStringNotContainsString('myreg/phossil:custom /app/phossil "$@"', $out);
    }

    public function testUnknownProfileReturnsNonZero(): void
    {
        $app = new Application();
        $command = new PrintWrapperCommand();
        $app->addCommand($command);

        $output = new BufferedOutput();
        $input = new ArrayInput(['--profile' => 'bogus', 'command' => 'docker:print-wrapper']);
        $input->setInteractive(false);
        $result = $command->run($input, $output);

        $this->assertSame(2, $result);
        $this->assertStringContainsString('unknown --profile: bogus', $output->fetch());
    }

    public function testEmittedShellParsesUnderBash(): void
    {
        $out = $this->runWrapper(['--profile' => 'full']);
        $tmp = tempnam(sys_get_temp_dir(), 'phossil-wrapper-');
        try {
            file_put_contents($tmp, $out);
            $exitCode = 0;
            $output = [];
            exec('bash -n ' . escapeshellarg($tmp) . ' 2>&1', $output, $exitCode);
            $this->assertSame(0, $exitCode, "emitted shell failed bash -n: " . implode("\n", $output));
        } finally {
            @unlink($tmp);
        }
    }
}
