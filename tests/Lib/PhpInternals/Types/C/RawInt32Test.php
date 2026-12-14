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

namespace Phossil\Lib\PhpInternals\Types\C;

use PHPUnit\Framework\TestCase;
use Phossil\Lib\PhpInternals\CastedCData;
use Phossil\Lib\PhpInternals\ZendTypeReader;
use Phossil\Lib\Process\Pointer\Pointer;

class RawInt32Test extends TestCase
{
    public function testGetCTypeName(): void
    {
        $cdata = \FFI::cdef()->new('int32_t');
        $rawint32 = new RawInt32(
            new CastedCData(
                $cdata,
                $cdata,
            ),
            new Pointer(
                RawInt32::class,
                123,
                8,
            ),
        );
        $type_reader = new ZendTypeReader(ZendTypeReader::V82);
        $this->assertIsInt($type_reader->sizeOf($rawint32->getCTypeName()));
    }

    public function testFromCastedCData(): void
    {
        $cdata = \FFI::cdef()->new('int32_t');
        $cdata->cdata = 123;
        $casted_cdata = new CastedCData(
            $cdata,
            $cdata,
        );

        $rawint32 = RawInt32::fromCastedCData(
            $casted_cdata,
            new Pointer(
                RawInt32::class,
                128,
                8,
            ),
        );

        $this->assertSame(123, $rawint32->value);
    }

    public function testGetPointer(): void
    {
        $cdata = \FFI::cdef()->new('int32_t');
        $rawint32 = new RawInt32(
            new CastedCData(
                $cdata,
                $cdata,
            ),
            new Pointer(
                RawInt32::class,
                123,
                8,
            ),
        );
        $this->assertSame(123, $rawint32->getPointer()->address);
        $this->assertSame(8, $rawint32->getPointer()->size);
    }
}
