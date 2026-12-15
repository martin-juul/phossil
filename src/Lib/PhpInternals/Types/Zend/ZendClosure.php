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

use FFI;
use Phossil\Lib\PhpInternals\CastedCData;
use Phossil\Lib\PhpInternals\ZendTypeReader;
use Phossil\Lib\Process\Pointer\Pointer;
use Phossil\Lib\Process\Pointer\PointedTypeResolver;
use Phossil\Lib\Process\Pointer\PointedTypeResolverAware;

/**
 * @psalm-consistent-constructor
 * @psalm-suppress ClassMustBeFinal
 */
class ZendClosure implements PointedTypeResolverAware
{
    use InlineCDataCreatorTrait;

    /** @psalm-suppress PropertyNotSetInConstructor */
    public ZendObject $std;

    /** @psalm-suppress PropertyNotSetInConstructor */
    public ZendFunction $func;

    /**
     * PHP <= 8.5 inline zval; PHP 8.6 direct zend_object pointer.
     * @psalm-suppress PropertyNotSetInConstructor
     * @var Zval|Pointer<ZendObject>|null
     */
    public Zval|Pointer|null $this_ptr;

    /** @var Pointer<ZendClassEntry>|null */
    public ?Pointer $called_scope;

    /**
     * @param CastedCData<\FFI\PhpInternals\zend_closure> $casted_cdata
     * @param Pointer<ZendClosure> $pointer
     */
    public function __construct(
        private CastedCData $casted_cdata,
        private Pointer $pointer,
    ) {
        unset($this->std);
        unset($this->func);
        unset($this->this_ptr);
        unset($this->called_scope);
    }

    public function __get(string $field_name): mixed
    {
        return match ($field_name) {
            'std' => $this->std = new ZendObject(
                $this->casted_cdata->createSubView($this->casted_cdata->casted->std),
                new Pointer(
                    ZendObject::class,
                    $this->pointer->address,
                    FFI::typeof($this->casted_cdata->casted->std)->getSize(),
                ),
            ),
            'func' => $this->func = new ZendFunction(
                $this->casted_cdata->createSubView($this->casted_cdata->casted->func),
                new Pointer(
                    ZendFunction::class,
                    $this->pointer->address
                    +
                    FFI::typeof($this->casted_cdata->casted)->getStructFieldOffset('func'),
                    FFI::typeof($this->casted_cdata->casted->func)->getSize(),
                ),
            ),
            'this_ptr' => $this->this_ptr = $this->readThisPtr(),
            'called_scope' => $this->called_scope = $this->casted_cdata->casted->called_scope !== null
                ? Pointer::fromCData(
                    ZendClassEntry::class,
                    $this->casted_cdata->casted->called_scope,
                )
                : null
            ,
        };
    }

    /**
     * PHP <= 8.5 stores the bound object as an inline zval; PHP 8.6
     * changed it to a plain zend_object pointer. Use the FFI field size
     * to tell the two layouts apart (16-byte zval vs 8-byte pointer).
     *
     * @return Zval|Pointer<ZendObject>|null
     */
    private function readThisPtr(): Zval|Pointer|null
    {
        $field_type = \FFI::typeof($this->casted_cdata->casted)->getStructFieldType('this_ptr');
        if ($field_type->getSize() === 8) {
            /** @var \FFI\CPointer|null $pointer */
            $pointer = $this->casted_cdata->casted->this_ptr;
            return $pointer !== null
                ? Pointer::fromCData(ZendObject::class, $pointer)
                : null;
        }
        return $this->createInlineDereferencable('this_ptr', Zval::class);
    }

    #[\Override]
    public static function getCTypeName(): string
    {
        return 'zend_closure';
    }

    #[\Override]
    public static function fromCastedCDataWithResolver(
        CastedCData $casted_cdata,
        Pointer $pointer,
        PointedTypeResolver $pointed_type_resolver,
    ): static {
        /**
         * @var CastedCData<\FFI\PhpInternals\zend_closure> $casted_cdata
         * @var Pointer<ZendClosure> $pointer
         */
        $self = new static($casted_cdata, $pointer);
        $self->pointed_type_resolver = $pointed_type_resolver;
        return $self;
    }

    /** @return Pointer<ZendClosure> */
    #[\Override]
    public function getPointer(): Pointer
    {
        return $this->pointer;
    }

    /**
     * @param Pointer<ZendObject> $pointer
     * @return Pointer<ZendClosure>
     */
    public static function getPointerFromZendObjectPointer(
        Pointer $pointer,
        ZendTypeReader $zend_type_reader,
    ): Pointer {
        return new Pointer(
            ZendClosure::class,
            $pointer->address,
            $zend_type_reader->sizeOf('zend_closure'),
        );
    }
}
