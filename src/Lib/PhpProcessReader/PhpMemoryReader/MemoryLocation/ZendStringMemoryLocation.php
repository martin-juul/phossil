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

namespace Phossil\Lib\PhpProcessReader\PhpMemoryReader\MemoryLocation;

use Phossil\Lib\PhpInternals\Types\Zend\ZendString;
use Phossil\Lib\Process\Pointer\Dereferencer;

final class ZendStringMemoryLocation extends RefcountedMemoryLocation
{
    public function __construct(
        int $address,
        int $size,
        int $refcount,
        int $type_info,
        public string $value,
        /** Pre-computed hash from zend_string.h (0 = not yet computed by PHP) */
        public int $hash = 0,
    ) {
        parent::__construct(
            $address,
            $size,
            $refcount,
            $type_info,
        );
    }

    public static function fromZendString(
        ZendString $zend_string,
        Dereferencer $dereferencer,
    ): self {
        $raw_string = $zend_string->toString($dereferencer);
        return new self(
            $zend_string->getPointer()->address,
            $zend_string->getSize(),
            $zend_string->gc->refcount,
            $zend_string->gc->type_info,
            $raw_string,
            $zend_string->h,
        );
    }
}
