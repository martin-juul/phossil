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
use Phossil\BaseTestCase;

class CommandEnumeratorTest extends BaseTestCase
{
    public function testCanEnumerateCommands()
    {
        $enumerator = new CommandEnumerator(
            new GlobIterator(__DIR__ . '/CommandEnumeratorTestData/*/*Command.php')
        );
        $result = [];
        foreach ($enumerator as $command) {
            $result[] = $command;
        }
        $this->assertSame(
            [
                'Phossil\Command\Test1Directory\Test1Command',
                'Phossil\Command\Test1Directory\Test2Command',
                'Phossil\Command\Test2Directory\Test3Command',
                'Phossil\Command\Test2Directory\Test4Command',
            ],
            $result
        );
    }
}
