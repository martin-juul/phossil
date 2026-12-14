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

namespace Phossil\Lib\PhpInternals\Types\Zend\V70;

use Phossil\Lib\PhpInternals\Types\Zend\Bucket as BaseBucket;
use Phossil\Lib\Process\Pointer\CDataDereferencable;
use Phossil\Lib\Process\Pointer\Pointer;

final class Bucket extends BaseBucket implements CDataDereferencable
{
    #[\Override]
    public function __get(string $field_name): mixed
    {
        return match ($field_name) {
            'val' => $this->val = new Zval(
                $this->casted_cdata->createSubView($this->casted_cdata->casted->val),
                new Pointer(
                    Zval::class,
                    $this->pointer->address
                    +
                    \FFI::typeof($this->casted_cdata->casted)->getStructFieldOffset('val'),
                    \FFI::sizeof($this->casted_cdata->casted->val),
                ),
            ),
            default => parent::__get($field_name),
        };
    }
}
