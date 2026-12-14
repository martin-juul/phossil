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

use Phossil\Lib\Process\MemoryLocation;

/**
 * The `lxb_unicode_normalizer_t.buf` array allocated by
 * `lxb_unicode_normalizer_init`. Sized as
 * `4096 * sizeof(lxb_unicode_buffer_t)` = `4096 * 8` = 32768 B exactly,
 * landing as an 8-page LRUN inside the ZendMM main chunk.
 */
final class LexborUnicodeNormalizerBufferMemoryLocation extends MemoryLocation
{
}
