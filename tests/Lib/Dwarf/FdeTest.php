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

namespace Phossil\Lib\Dwarf;

use Phossil\BaseTestCase;

class FdeTest extends BaseTestCase
{
    public function testContainsAddress(): void
    {
        $cie = new Cie(1, -8, 16, '', 'zR', 0, null, null, null);
        $fde = new Fde(0x1000, 0x100, '', $cie);

        $this->assertTrue($fde->containsAddress(0x1000));
        $this->assertTrue($fde->containsAddress(0x1050));
        $this->assertTrue($fde->containsAddress(0x10ff));
        $this->assertFalse($fde->containsAddress(0x0fff));
        $this->assertFalse($fde->containsAddress(0x1100));
    }
}
