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

use Phossil\Lib\Elf\Structure\Elf64\Elf64SymbolTableEntry;
use Phossil\Lib\Integer\UInt64;

interface Elf64SymbolResolver
{
    public function resolve(string $symbol_name): Elf64SymbolTableEntry;

    public function getDtDebugAddress(): ?int;

    public function getBaseAddress(): UInt64;
}
