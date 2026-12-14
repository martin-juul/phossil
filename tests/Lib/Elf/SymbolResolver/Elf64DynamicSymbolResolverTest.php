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

namespace Phossil\Lib\Elf\SymbolResolver;

use Phossil\BaseTestCase;
use Phossil\Lib\ByteStream\IntegerByteSequence\LittleEndianReader;
use Phossil\Lib\ByteStream\StringByteReader;
use Phossil\Lib\Elf\Parser\Elf64Parser;
use Phossil\Lib\Elf\Structure\Elf64\Elf64SymbolTableEntry;

class Elf64DynamicSymbolResolverTest extends BaseTestCase
{
    public function testLoad()
    {
        $php_binary = new StringByteReader(
            file_get_contents(__DIR__ . '/../Parser/TestCase/test000.so')
        );
        $parser = new Elf64Parser(new LittleEndianReader());
        $resolver = Elf64DynamicSymbolResolver::load($parser, $php_binary);
        $main = $resolver->resolve('main');
        $this->assertFalse($main->isUndefined());
        $this->assertSame(Elf64SymbolTableEntry::STT_FUNC, $main->getType());
    }
}
