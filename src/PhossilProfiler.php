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

namespace Phossil;

use Composer\InstalledVersions;

final class PhossilProfiler
{
    public const TOOL_NAME = 'phossil';

    public static function getVersion(): string
    {
        return InstalledVersions::getPrettyVersion('phossil/phossil') ?? 'unknown';
    }

    public static function toolSignature(): string
    {
        return self::TOOL_NAME . ' ' . self::getVersion();
    }
}
