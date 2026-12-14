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

namespace Phossil\Converter;

final class PhpSpyCompatibleDataContext implements OriginalDataContext
{
    public function __construct(
        public int $lineno,
    ) {
    }

    #[\Override]
    public function toString(): string
    {
        return 'line:' . $this->lineno;
    }
}
