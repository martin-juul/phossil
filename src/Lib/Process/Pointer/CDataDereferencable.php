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

namespace Phossil\Lib\Process\Pointer;

use FFI\CData;
use Phossil\Lib\PhpInternals\CastedCData;

interface CDataDereferencable extends Dereferencable
{
    /**
     * @template T of CData
     * @param CastedCData<T> $casted_cdata
     * @param Pointer<self> $pointer
     */
    public static function fromCastedCData(
        CastedCData $casted_cdata,
        Pointer $pointer
    ): static;
}
