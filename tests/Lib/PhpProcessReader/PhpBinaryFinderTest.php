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

namespace Phossil\Lib\PhpProcessReader;

use Phossil\BaseTestCase;

class PhpBinaryFinderTest extends BaseTestCase
{
    public function testFindByProcessId()
    {
        $finder = new PhpBinaryFinder();
        $path = $finder->findByProcessId(getmypid());
        $this->assertStringContainsString('php', $path);
    }
}
