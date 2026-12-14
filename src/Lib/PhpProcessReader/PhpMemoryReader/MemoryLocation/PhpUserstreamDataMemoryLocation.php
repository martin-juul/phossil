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
 * The php_userstream_data_t abstract block backing a user-space stream
 * (pointed to by php_stream->abstract for streams whose ops->label is
 * "user-space").
 */
final class PhpUserstreamDataMemoryLocation extends MemoryLocation
{
}
