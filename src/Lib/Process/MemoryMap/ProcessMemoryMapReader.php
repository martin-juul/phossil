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

namespace Phossil\Lib\Process\MemoryMap;

use Phossil\Lib\File\FileReaderInterface;

final class ProcessMemoryMapReader
{
    public function __construct(
        private FileReaderInterface $file_reader,
    ) {
    }
    public function read(int $process_id): string
    {
        return $this->file_reader->readAll("/proc/{$process_id}/maps");
    }
}
