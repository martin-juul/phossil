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

    public function testV86HeaderMatchesPhp860Layout(): void
    {
        $reader = new ZendTypeReader(ZendTypeReader::V86);

        $expected_offsets = [
            ['zend_class_entry', 'ce_flags2', 32],
            ['zend_class_entry', 'function_table', 72],
            ['zend_class_entry', 'constants_table', 184],
            ['zend_class_entry', 'num_interfaces', 432],
            ['zend_class_entry', 'doc_comment', 504],
            ['zend_class_entry', 'info', 512],
            ['zend_executor_globals', 'symbol_table', 304],
            ['zend_executor_globals', 'included_files', 360],
            ['zend_executor_globals', 'function_table', 456],
            ['zend_executor_globals', 'class_table', 464],
            ['zend_executor_globals', 'zend_constants', 472],
            ['zend_executor_globals', 'vm_stack_top', 480],
            ['zend_executor_globals', 'vm_stack', 496],
            ['zend_executor_globals', 'current_execute_data', 512],
            ['zend_executor_globals', 'autoload_current_classnames', 576],
            ['zend_executor_globals', 'regular_list', 656],
            ['zend_executor_globals', 'ini_directives', 904],
            ['zend_executor_globals', 'modified_ini_directives', 912],
            ['zend_executor_globals', 'objects_store', 928],
            ['zend_executor_globals', 'exception', 1008],
            ['zend_executor_globals', 'errors', 1840],
            ['zend_executor_globals', 'filename_override', 1856],
            ['zend_compiler_globals', 'active_op_array', 48],
            ['zend_compiler_globals', 'function_table', 56],
            ['zend_compiler_globals', 'class_table', 64],
            ['zend_compiler_globals', 'interned_strings', 368],
            ['zend_compiler_globals', 'map_ptr_real_base', 504],
            ['zend_compiler_globals', 'short_circuiting_opnums', 592],
            ['zend_function_entry', 'flags', 32],
            ['zend_function_entry', 'doc_comment', 48],
            ['zend_fcall_info', 'param_count', 48],
            ['zend_fcall_info', 'named_params', 56],
            ['zend_op_array', 'function_name', 8],
            ['zend_op_array', 'T', 72],
            ['zend_op_array', 'fn_flags2', 76],
            ['zend_op_array', 'prop_info', 80],
            ['zend_op_array', 'opcodes', 104],
            ['zend_op_array', 'filename', 168],
            ['zend_internal_function', 'handler', 88],
            ['zend_internal_function', 'reserved', 112],
            ['zend_oparray_context', 'vars_size', 20],
            ['zend_oparray_context', 'in_finally', 77],
            ['zend_object_handlers', 'clone_obj_with', 32],
            ['zend_ini_entry', 'modified', 70],
            ['zend_ini_entry', 'def', 72],
            ['sapi_request_info', 'current_user', 120],
            ['sapi_request_info', 'argc', 128],
            ['sapi_globals_struct', 'sapi_started', 250],
            ['sapi_globals_struct', 'options', 252],
            ['sapi_globals_struct', 'global_stat', 256],
            ['sapi_globals_struct', 'post_max_size', 424],
            ['sapi_globals_struct', 'global_request_time', 432],
            ['sapi_globals_struct', 'send_header_fcc', 496],
            ['php_stream', 'orig_path', 152],
            ['php_stream', 'enclosing_stream', 216],
            ['php_stream', 'error_list', 224],
            ['php_stream', 'poll_watchers', 232],
            ['phar_entry_info', 'metadata_str', 40],
            ['phar_entry_info', 'filename', 48],
            ['phar_entry_info', 'fp', 80],
            ['phar_entry_info', 'inode', 144],
            ['phar_archive_data', 'manifest', 56],
            ['phar_archive_data', 'virtual_dirs', 112],
            ['phar_archive_data', 'mounted_dirs', 168],
            ['phar_archive_data', 'fp', 240],
            ['phar_archive_data', 'ufp', 248],
            ['phar_archive_data', 'signature', 264],
            ['phar_globals_truncated', 'cache_list', 176],
            ['phar_globals_truncated', 'phar_SERVER_mung_list', 184],
            ['phar_globals_truncated', 'cwd', 376],
            ['phar_globals_truncated', 'last_phar_name', 408],
            ['phar_globals_truncated', 'last_alias_len', 416],
            ['phar_globals_truncated', 'last_alias', 424],
            ['phar_globals_truncated', 'mime_types', 440],
            ['zend_closure', 'func', 56],
            ['zend_closure', 'this_ptr', 312],
            ['zend_closure', 'called_scope', 320],
            ['pdo_pgsql_db_handle', 'prepared_stmts', 64],
            ['pdo_pgsql_db_handle', 'default_chunk_size', 88],
            ['pdo_pgsql_stmt', 'chunk_size', 88],
            ['pdo_pgsql_stmt', 'is_cursor_declared', 97],
            ['zend_mm_chunk', 'next_shadow', 24],
            ['zend_mm_chunk', 'heap_slot', 64],
            ['zend_mm_huge_list', 'prev', 24],
        ];
        foreach ($expected_offsets as [$type, $field, $expected_offset]) {
            [$offset] = $reader->getOffsetAndSizeOfMember($type, $field);
            $this->assertSame($expected_offset, $offset, "unexpected offset for {$type}::{$field}");
        }

        $expected_sizes = [
            'zend_class_entry' => 528,
            'zend_function_entry' => 56,
            'zend_arg_info' => 40,
            'zend_fcall_info' => 64,
            'zend_op_array' => 256,
            'zend_internal_function' => 160,
            'zend_function' => 256,
            'zend_oparray_context' => 80,
            'zend_object_handlers' => 208,
            'zend_ini_entry' => 80,
            'sapi_request_info' => 152,
            'sapi_globals_struct' => 624,
            'php_stream' => 240,
            'phar_entry_info' => 152,
            'phar_archive_data' => 304,
            'phar_globals_truncated' => 496,
            'zend_closure' => 336,
            'pdo_pgsql_db_handle' => 104,
            'pdo_pgsql_stmt' => 104,
            'zend_mm_heap' => 496,
            'zend_mm_huge_list' => 32,
            'zend_mm_chunk' => 2672,
        ];
        foreach ($expected_sizes as $type => $expected_size) {
            $this->assertSame($expected_size, $reader->sizeOf($type), "unexpected size for {$type}");
        }
    }
}
