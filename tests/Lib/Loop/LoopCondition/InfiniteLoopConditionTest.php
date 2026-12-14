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

class InfiniteLoopConditionTest extends BaseTestCase
{
    public function testShouldContinue(): void
    {
        $condition = new InfiniteLoopCondition();
        $this->assertTrue($condition->shouldContinue());
        $this->assertTrue($condition->shouldContinue());
        $this->assertTrue($condition->shouldContinue());
    }
}
