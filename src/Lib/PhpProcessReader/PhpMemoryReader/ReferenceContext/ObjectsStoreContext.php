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

use Phossil\Lib\PhpProcessReader\PhpMemoryReader\MemoryLocation\ObjectsStoreMemoryLocation;

final class ObjectsStoreContext implements ReferenceContext
{
    use ReferenceContextDefault;

    public function __construct(
        public ObjectsStoreMemoryLocation $objects_store_memory_location,
    ) {
    }

    #[\Override]
    public function getLocations(): iterable
    {
        return [$this->objects_store_memory_location];
    }

    #[\Override]
    public function getContexts(): iterable
    {
        return [
            '#count' => count($this->referencing_contexts),
        ];
    }

    #[\Override]
    public function getLinkStrength(string $link_name): EdgeStrength
    {
        return EdgeStrength::Weak;
    }
}
