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

namespace Phossil\Inspector\Settings\OutputSettings;

/**
 * @immutable
 */
final class OutputSettings
{
    /**
     * @param string $magband_timestamps 'none' or 'delta'
     */
    public function __construct(
        public string $output_format,
        public ?string $output_path = null,
        public string $magband_timestamps = 'none',
        public bool $magband_compress = false,
    ) {
    }

    public function hasMagbandTimestamps(): bool
    {
        return $this->magband_timestamps === 'delta';
    }

    public function isMagband(): bool
    {
        return $this->output_format === 'magband';
    }

    public function isMagbandBundled(): bool
    {
        return $this->output_format === 'magband-bundled';
    }

    public function isTemplate(): bool
    {
        return !$this->isMagband() && !$this->isMagbandBundled();
    }

    public function getTemplateName(): string
    {
        // "template:phpspy" → "phpspy", plain "phpspy" → "phpspy"
        if (str_starts_with($this->output_format, 'template:')) {
            return substr($this->output_format, strlen('template:'));
        }
        return $this->output_format;
    }
}
