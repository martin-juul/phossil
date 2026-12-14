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

namespace Phossil\Converter\Magband;

use Phossil\Converter\ParsedCallTrace;

/** @psalm-immutable */
final class MagbandSample
{
    /**
     * @param array<string, string>|null $annotations Key-value pairs from
     *        SAMPLE_ANNOTATION events following this sample.
     */
    public function __construct(
        public ParsedCallTrace $trace,
        public ?int $timestamp_delta_us = null,
        public ?int $accumulated_timestamp_us = null,
        public ?int $pid = null,
        public ?array $annotations = null,
    ) {
    }
}
