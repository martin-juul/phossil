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

namespace Phossil\Lib\Elf\Process;

use Phossil\Lib\Process\MemoryMap\ProcessModuleMemoryMapInterface;
use Phossil\Lib\Process\MemoryReader\MemoryReaderInterface;

final class BinaryFingerprintCreator
{
    private const ELF_HEADER_SIZE = 64;

    public function __construct(
        private MemoryReaderInterface $memory_reader,
    ) {
    }

    public function createFromProcessModuleMemoryMap(
        int $pid,
        ProcessModuleMemoryMapInterface $process_module_memory_map,
    ): BinaryFingerprint {
        $base_address = $process_module_memory_map->getBaseAddress();
        try {
            $header_cdata = $this->memory_reader->read($pid, $base_address, self::ELF_HEADER_SIZE);
            $header_bytes = '';
            for ($i = 0; $i < self::ELF_HEADER_SIZE; $i++) {
                /** @var int $byte */
                $byte = $header_cdata[$i];
                $header_bytes .= chr($byte);
            }
            return BinaryFingerprint::fromProcessModuleMemoryMapAndElfHeader(
                $process_module_memory_map,
                $header_bytes,
            );
        } catch (\Throwable) {
            return BinaryFingerprint::fromProcessModuleMemoryMap($process_module_memory_map);
        }
    }
}
