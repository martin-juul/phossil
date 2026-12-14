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
use Phossil\Lib\PhpProcessReader\PhpMemoryReader\ReferenceContext\FunctionDefinitionContext;
use Phossil\Lib\PhpProcessReader\PhpMemoryReader\ReferenceContext\ReferenceContext;
use Phossil\Lib\Process\Pointer\Pointer;

/**
 * Result of collectZendFunction containing the context and any
 * deferred array pointers that need EmitArrayJob processing.
 */
final class FunctionCollectionResult
{
    /**
     * @param list<array{Pointer<ZendArray>, string, ReferenceContext}> $deferred_arrays
     */
    public function __construct(
        public FunctionDefinitionContext $context,
        /** @var list<array{Pointer<ZendArray>, string, ReferenceContext}> */
        public array $deferred_arrays = [],
    ) {
    }
}
