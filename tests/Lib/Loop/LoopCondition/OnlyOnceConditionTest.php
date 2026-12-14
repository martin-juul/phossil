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

namespace Phossil\Lib\Loop\LoopCondition;

use Phossil\BaseTestCase;

class OnlyOnceConditionTest extends BaseTestCase
{
    public function testShouldContinue(): void
    {
        $condition = new OnlyOnceCondition();
        $this->assertTrue($condition->shouldContinue());
        $this->assertFalse($condition->shouldContinue());
    }
}
