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

namespace Phossil\Converter;

use Throwable;

final class PhpSpyCompatibleParserException extends \Exception
{
    public function __construct(
        string $message,
        public int $lineno_before_parse,
        int $code = 0,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
