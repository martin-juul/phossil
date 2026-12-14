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

use Phossil\Lib\PhpProcessReader\PhpMemoryReader\MemoryLocation\StaticMembersTableMemoryLocation;

final class ClassStaticPropertiesContext implements ReferenceContext
{
    use ReferenceContextDefault;

    public function __construct(
        public StaticMembersTableMemoryLocation $memory_location
    ) {
    }

    #[\Override]
    public function getLocations(): iterable
    {
        return [$this->memory_location];
    }

    #[\Override]
    public function getContexts(): iterable
    {
        return [
            '#count' => count($this->referencing_contexts),
        ];
    }
}
