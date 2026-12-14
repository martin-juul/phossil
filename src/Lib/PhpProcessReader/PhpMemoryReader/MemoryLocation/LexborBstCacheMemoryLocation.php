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
 * The pointer-list buffer of a `lexbor_array_t.list` field used as the
 * `lexbor_dobject_t.cache`. Sized as `chunk_size * sizeof(void*)` (default
 * 512 * 8 = 4096 B), so it typically lands in a single 4 KB ZendMM page.
 */
final class LexborBstCacheMemoryLocation extends MemoryLocation
{
}
