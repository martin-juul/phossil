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

namespace Phossil\Inspector\Daemon\Dispatcher;

use Phossil\BaseTestCase;

class TargetProcessDescriptorTest extends BaseTestCase
{
    public function testGetInvalid()
    {
        $this->assertTrue(
            TargetProcessDescriptor::getInvalid() === TargetProcessDescriptor::getInvalid()
        );
        $this->assertSame(0, TargetProcessDescriptor::getInvalid()->pid);
    }
}
