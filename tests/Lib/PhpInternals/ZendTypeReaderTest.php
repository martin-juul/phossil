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

namespace Phossil\Lib\PhpInternals;

use FFI;
use Phossil\Lib\FFI\FFIHelper;
use Phossil\BaseTestCase;

class ZendTypeReaderTest extends BaseTestCase
{
    public function testReadAsZendString()
    {
        $reader = new ZendTypeReader(ZendTypeReader::V74);
        $string_size = $reader->sizeOf('zend_string');
        $data = FFIHelper::new("char[{$string_size}]");
        FFI::memset($data, 0, $string_size);
        /** @var CastedCData<FFI\PhpInternals\zend_string> $string */
        $string = $reader->readAs('zend_string', $data);
        $this->assertSame(0, $string->casted->gc->refcount);
        $this->assertSame(0, $string->casted->gc->u->type_info);
        $this->assertSame(0, $string->casted->h);
        $this->assertSame(0, $string->casted->len);
        $this->assertSame(chr(0), $string->casted->val[0]);
    }

    public function testV85HeaderMatchesPhp8513Layout(): void
    {
        $reader = new ZendTypeReader(ZendTypeReader::V85);

        // PHP 8.5.13 added hard_limit / hard_limit_percent / fallible to
        // zend_mm_heap, shifting huge_list and main_chunk by 16 bytes.
        // These offsets are checked against a live php:8.5.13 build.
        $expected_heap_offsets = [
            'size' => 0x10,
            'peak' => 0x18,
            'real_size' => 0x118,
            'limit' => 0x128,
            'hard_limit' => 0x130,
            'hard_limit_percent' => 0x138,
            'overflow' => 0x140,
            'fallible' => 0x144,
            'huge_list' => 0x148,
            'main_chunk' => 0x150,
            'cached_chunks' => 0x158,
            'chunks_count' => 0x160,
            'peak_chunks_count' => 0x164,
            'cached_chunks_count' => 0x168,
            'avg_chunks_count' => 0x170,
            'last_chunks_delete_boundary' => 0x178,
            'last_chunks_delete_count' => 0x17c,
            'max_allocs' => 0x1b0,
        ];
        foreach ($expected_heap_offsets as $field => $expected_offset) {
            [$offset] = $reader->getOffsetAndSizeOfMember('zend_mm_heap', $field);
            $this->assertSame(
                $expected_offset,
                $offset,
                "unexpected offset for zend_mm_heap::{$field}"
            );
        }

        [$offset] = $reader->getOffsetAndSizeOfMember(
            'zend_compiler_globals',
            'interned_strings_fallible'
        );
        $this->assertSame(0x1bb, $offset);

        [$offset] = $reader->getOffsetAndSizeOfMember(
            'phar_entry_info',
            'fileinfo_lock_count'
        );
        $this->assertSame(0x74, $offset);
    }
}
