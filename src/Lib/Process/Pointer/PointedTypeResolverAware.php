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

use Phossil\Lib\PhpInternals\CastedCData;

interface PointedTypeResolverAware extends Dereferencable
{
    /**
     * @template T of \FFI\CData
     * @param CastedCData<T> $casted_cdata
     * @param Pointer<self> $pointer
     */
    public static function fromCastedCDataWithResolver(
        CastedCData $casted_cdata,
        Pointer $pointer,
        PointedTypeResolver $pointed_type_resolver,
    ): static;
}
