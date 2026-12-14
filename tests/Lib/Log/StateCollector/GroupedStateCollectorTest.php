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

namespace Phossil\Lib\Log\StateCollector;

use Phossil\BaseTestCase;

class GroupedStateCollectorTest extends BaseTestCase
{
    public function testCollect()
    {
        $collector = new GroupedStateCollector(
            new class implements StateCollector {
                public function collect(): array
                {
                    return ['a' => 1];
                }
            },
            new class implements StateCollector {
                public function collect(): array
                {
                    return ['b' => 2];
                }
            }
        );
        $this->assertSame(
            [
                'a' => 1,
                'b' => 2,
            ],
            $collector->collect()
        );
    }
}
