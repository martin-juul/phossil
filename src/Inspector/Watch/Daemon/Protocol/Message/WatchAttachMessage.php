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

namespace Phossil\Inspector\Watch\Daemon\Protocol\Message;

use Phossil\Inspector\Watch\Daemon\Searcher\WatchTargetDescriptor;

final class WatchAttachMessage
{
    public function __construct(
        public readonly WatchTargetDescriptor $process_descriptor,
    ) {
    }
}
