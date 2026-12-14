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

namespace Phossil\Lib\PhpInternals\Types\Zend;

use FFI\CData;
use Phossil\Lib\FFI\CastedTypeProvider;
use Phossil\Lib\PhpInternals\CastedCData;
use Phossil\Lib\PhpInternals\ZendTypeReader;

final class ZendCastedTypeProvider implements CastedTypeProvider
{
    public function __construct(
        private ZendTypeReader $zend_type_reader,
    ) {
    }

    #[\Override]
    public function readAs(string $ctype_name, CData $buffer): CastedCData
    {
        /** @var CastedCData<CData> */
        return $this->zend_type_reader->readAs($ctype_name, $buffer);
    }
}
