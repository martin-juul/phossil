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

use PHPUnit\Framework\TestCase;
use Phossil\Lib\PhpInternals\VersionedPointedTypeResolver;
use Phossil\Lib\PhpInternals\ZendTypeReader;
use Phossil\Lib\Process\Pointer\Pointer;

class ZendClosureTest extends TestCase
{
    private function poke(\FFI\CData $raw, int $offset, int $size, int $value): void
    {
        $packed = pack('P', $value);
        for ($b = 0; $b < $size; $b++) {
            $raw[$offset + $b] = \ord($packed[$b]);
        }
    }

    public function testV85ThisPtrIsInlineZval(): void
    {
        $version = ZendTypeReader::V85;
        $reader = new ZendTypeReader($version);
        $size = $reader->sizeOf('zend_closure');
        $raw = \FFI::cdef()->new("unsigned char[{$size}]");

        [$off, $zval_size] = $reader->getOffsetAndSizeOfMember('zend_closure', 'this_ptr');
        $object_addr = 0x7f0000123000;
        $this->poke($raw, $off, 8, $object_addr);
        // zval.u1.v.type = IS_OBJECT (8) at +8 of the zval.
        $raw[$off + 8] = 8;

        $casted = $reader->readAs('zend_closure', $raw);
        $closure = ZendClosure::fromCastedCDataWithResolver(
            $casted,
            new Pointer(ZendClosure::class, 0x1000, $size),
            new VersionedPointedTypeResolver($version),
        );
        $this->assertSame($zval_size, 16);
        $this->assertInstanceOf(Zval::class, $closure->this_ptr);
    }

    public function testV86ThisPtrIsDirectZendObjectPointer(): void
    {
        $version = ZendTypeReader::V86;
        $reader = new ZendTypeReader($version);
        $size = $reader->sizeOf('zend_closure');
        $raw = \FFI::cdef()->new("unsigned char[{$size}]");

        [$off, $ptr_size] = $reader->getOffsetAndSizeOfMember('zend_closure', 'this_ptr');
        $object_addr = 0x7f0000123000;
        $this->poke($raw, $off, $ptr_size, $object_addr);

        $casted = $reader->readAs('zend_closure', $raw);
        $closure = ZendClosure::fromCastedCDataWithResolver(
            $casted,
            new Pointer(ZendClosure::class, 0x1000, $size),
            new VersionedPointedTypeResolver($version),
        );
        $this->assertSame($ptr_size, 8);
        $this->assertInstanceOf(Pointer::class, $closure->this_ptr);
        $this->assertSame($object_addr, $closure->this_ptr->address);
    }
}
