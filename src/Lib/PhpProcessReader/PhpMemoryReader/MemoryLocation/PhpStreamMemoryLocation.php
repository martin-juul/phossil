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
 * The php_stream struct (one per stream resource), pointed to by
 * zend_resource->ptr for stream-typed resources.
 */
final class PhpStreamMemoryLocation extends MemoryLocation
{
}
