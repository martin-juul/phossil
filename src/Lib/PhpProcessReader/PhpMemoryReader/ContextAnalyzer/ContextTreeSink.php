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

namespace Phossil\Lib\PhpProcessReader\PhpMemoryReader\ContextAnalyzer;

use Phossil\Lib\PhpProcessReader\PhpMemoryReader\ReferenceContext\EdgeStrength;
use Phossil\Lib\Process\MemoryLocation;

interface ContextTreeSink
{
    /**
     * @param iterable<array-key, MemoryLocation> $locations
     * @param array<string, mixed> $attributes
     */
    public function emitNode(
        int $node_id,
        ?int $parent_node_id,
        string $link_name,
        string $type,
        iterable $locations,
        array $attributes,
        EdgeStrength $edge_strength = EdgeStrength::Strong,
    ): void;

    public function emitReference(
        int $reference_node_id,
        ?int $parent_node_id,
        string $link_name,
        EdgeStrength $edge_strength = EdgeStrength::Strong,
    ): void;

    /** Whether traversed context nodes can release their child references for GC */
    public function allowsRelease(): bool;
}
