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

namespace Phossil\Command;

use GlobIterator;
use PHPUnit\Framework\TestCase;

/**
 * Enforces that every registered Phossil command extends PhossilCommand and
 * classifies itself via getDockerProfile(). The abstract method on
 * PhossilCommand already produces a class-load fatal for concrete
 * subclasses that forget to implement it; this test catches the other
 * mode — a new command that extends Symfony's Command directly and
 * therefore sidesteps classification entirely.
 */
class DockerProfileCoverageTest extends TestCase
{
    /**
     * @return iterable<array{class-string}>
     */
    public static function allCommandClasses(): iterable
    {
        $enumerator = new CommandEnumerator(
            new GlobIterator(__DIR__ . '/../../src/Command/*/*Command.php')
        );
        foreach ($enumerator as $commandClass) {
            yield $commandClass => [$commandClass];
        }
    }

    /**
     * @param class-string $commandClass
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('allCommandClasses')]
    public function testCommandExtendsPhossilCommand(string $commandClass): void
    {
        $this->assertTrue(
            is_subclass_of($commandClass, PhossilCommand::class),
            "{$commandClass} must extend Phossil\\Command\\PhossilCommand"
            . " so that getDockerProfile() classification is enforced."
        );
    }

    /**
     * @param class-string $commandClass
     */
    #[\PHPUnit\Framework\Attributes\DataProvider('allCommandClasses')]
    public function testCommandClassificationIsAKnownDockerProfile(string $commandClass): void
    {
        $this->assertTrue(
            is_subclass_of($commandClass, PhossilCommand::class),
            "{$commandClass} must extend PhossilCommand (see other test)."
        );
        /** @var class-string<PhossilCommand> $commandClass */
        $profile = $commandClass::getDockerProfile();
        $this->assertContains(
            $profile,
            DockerProfile::cases(),
            "{$commandClass}::getDockerProfile() must return a DockerProfile enum case."
        );
    }
}
