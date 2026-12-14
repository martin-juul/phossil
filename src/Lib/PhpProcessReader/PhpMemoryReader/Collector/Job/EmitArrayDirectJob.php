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

namespace Phossil\Lib\PhpProcessReader\PhpMemoryReader\Collector\Job;

use Phossil\Lib\PhpInternals\Types\Zend\ZendArray;
use Phossil\Lib\PhpProcessReader\PhpMemoryReader\Collector\CollectorContext;
use Phossil\Lib\PhpProcessReader\PhpMemoryReader\Collector\CollectorJob;
use Phossil\Lib\PhpProcessReader\PhpMemoryReader\Collector\JobQueue;
use Phossil\Lib\PhpProcessReader\PhpMemoryReader\ReferenceContext\EdgeStrength;

/**
 * Emit a ZendArray that has already been dereferenced (not from a pointer).
 * Used when the array value is already available (e.g., object->properties).
 */
final class EmitArrayDirectJob implements CollectorJob
{
    public function __construct(
        private ZendArray $array,
        private ?int $parent_node_id,
        private string $link_name,
        private EdgeStrength $edge_strength = EdgeStrength::Strong,
    ) {
    }

    #[\Override]
    public function execute(CollectorContext $ctx, JobQueue $queue): void
    {
        EmitArrayJob::processZendArray(
            $this->array,
            $this->parent_node_id,
            $this->link_name,
            $this->edge_strength,
            $ctx,
            $queue,
        );
    }
}
