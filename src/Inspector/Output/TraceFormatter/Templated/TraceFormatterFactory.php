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

namespace Phossil\Inspector\Output\TraceFormatter\Templated;

use Phossil\Inspector\Output\TraceFormatter\CallTraceFormatter;
use Phossil\Inspector\Settings\OutputSettings\OutputSettings;

/** @psalm-suppress ClassMustBeFinal */
class TraceFormatterFactory
{
    /** @var array<string, TemplatedCallTraceFormatter> */
    private array $cache = [];

    public function __construct(
        private TemplatePathResolverInterface $template_path_resolver
    ) {
    }

    public function createFromSettings(OutputSettings $settings): CallTraceFormatter
    {
        $template_name = $settings->getTemplateName();
        if (!isset($this->cache[$template_name])) {
            $this->cache[$template_name] = new TemplatedCallTraceFormatter(
                $this->template_path_resolver,
                $template_name
            );
        }
        return $this->cache[$template_name];
    }
}
