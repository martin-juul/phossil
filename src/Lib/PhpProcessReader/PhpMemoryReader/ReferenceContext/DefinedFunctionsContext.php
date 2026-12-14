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

namespace Phossil\Lib\PhpProcessReader\PhpMemoryReader\ReferenceContext;

use Phossil\Lib\PhpProcessReader\PhpMemoryReader\MemoryLocation\ZendArrayMemoryLocation;
use Phossil\Lib\PhpProcessReader\PhpMemoryReader\MemoryLocation\ZendArrayTableMemoryLocation;

final class DefinedFunctionsContext implements ReferenceContext
{
    use ReferenceContextDefault;

    public function __construct(
        private ZendArrayMemoryLocation $header_memory_location,
        private ZendArrayTableMemoryLocation $table_memory_location,
    ) {
    }

    #[\Override]
    public function getLocations(): array
    {
        return [$this->header_memory_location, $this->table_memory_location];
    }

    #[\Override]
    public function getContexts(): iterable
    {
        return [
            '#count' => count($this->referencing_contexts),
        ];
    }
}
