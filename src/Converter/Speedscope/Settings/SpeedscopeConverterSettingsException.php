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

namespace Phossil\Converter\Speedscope\Settings;

use Phossil\Inspector\Settings\InspectorSettingsException;

final class SpeedscopeConverterSettingsException extends InspectorSettingsException
{
    public const UNSUPPORTED_UTF8_ERROR_HANDLING = 1;

    protected const array ERRORS = [
        self::UNSUPPORTED_UTF8_ERROR_HANDLING => 'unsupported utf8 error handling type is specified',
    ];
}
