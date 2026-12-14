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

namespace Phossil\Lib\PhpInternals\Types\Zend;

use Phossil\Lib\PhpInternals\CastedCData;
use Phossil\Lib\Process\Pointer\PointedTypeResolver;
use Phossil\Lib\Process\Pointer\PointedTypeResolverAware;
use Phossil\Lib\Process\Pointer\Pointer;

/**
 * @psalm-consistent-constructor
 * @psalm-suppress ClassMustBeFinal
 */
class ZendReference implements PointedTypeResolverAware
{
    use InlineCDataCreatorTrait;

    /** @psalm-suppress PropertyNotSetInConstructor */
    public ZendRefcountedH $gc;

    /** @psalm-suppress PropertyNotSetInConstructor */
    public Zval $val;

    /**
     * @param CastedCData<\FFI\PhpInternals\zend_reference> $casted_cdata
     * @param Pointer<ZendReference> $pointer
     */
    public function __construct(
        private CastedCData $casted_cdata,
        private Pointer $pointer,
    ) {
        unset($this->gc);
        unset($this->val);
    }

    public function __get(string $field_name): mixed
    {
        return match ($field_name) {
            'gc' => $this->gc = new ZendRefcountedH(
                $this->casted_cdata->createSubView($this->casted_cdata->casted->gc)
            ),
            'val' => $this->val = $this->createInlineDereferencable('val', Zval::class),
        };
    }

    #[\Override]
    public static function getCTypeName(): string
    {
        return 'zend_reference';
    }

    #[\Override]
    public static function fromCastedCDataWithResolver(
        CastedCData $casted_cdata,
        Pointer $pointer,
        PointedTypeResolver $pointed_type_resolver,
    ): static {
        /**
         * @var CastedCData<\FFI\PhpInternals\zend_reference> $casted_cdata
         * @var Pointer<self> $pointer
         */
        $self = new static($casted_cdata, $pointer);
        $self->pointed_type_resolver = $pointed_type_resolver;
        return $self;
    }

    #[\Override]
    public function getPointer(): Pointer
    {
        return $this->pointer;
    }
}
