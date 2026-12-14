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

namespace Phossil\Lib\PhpInternals\Types\Php;

use FFI\PhpInternals\pdo_pgsql_stmt;
use Phossil\Lib\PhpInternals\CastedCData;
use Phossil\Lib\Process\Pointer\CDataDereferencable;
use Phossil\Lib\Process\Pointer\Pointer;

final class PdoPgsqlStmt implements CDataDereferencable
{
    /**
     * @param CastedCData<pdo_pgsql_stmt> $casted_cdata
     * @param Pointer<PdoPgsqlStmt> $pointer
     */
    public function __construct(
        private CastedCData $casted_cdata,
        private Pointer $pointer,
    ) {
    }

    #[\Override]
    public static function getCTypeName(): string
    {
        return 'pdo_pgsql_stmt';
    }

    #[\Override]
    public static function fromCastedCData(CastedCData $casted_cdata, Pointer $pointer): static
    {
        /**
         * @var CastedCData<pdo_pgsql_stmt> $casted_cdata
         * @var Pointer<self> $pointer
         */
        return new self($casted_cdata, $pointer);
    }

    #[\Override]
    public function getPointer(): Pointer
    {
        return $this->pointer;
    }
}
