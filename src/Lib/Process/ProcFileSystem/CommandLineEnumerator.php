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

namespace Phossil\Lib\Process\ProcFileSystem;

use IteratorAggregate;
use Phossil\Lib\File\FileReaderInterface;

/** @implements IteratorAggregate<int, string> */
final class CommandLineEnumerator implements IteratorAggregate
{
    public function __construct(
        private FileReaderInterface $file_reader
    ) {
    }

    /**
     * @psalm-return \Generator<int, string, mixed, void>
     */
    #[\Override]
    public function getIterator(): \Generator
    {
        /**
         * @var string $full_path
         * @var \SplFileInfo $item
         */
        foreach (new \GlobIterator('/proc/*/cmdline') as $full_path => $item) {
            if (file_exists($full_path) === false) {
                continue;
            }
            $command_line = $this->file_reader->readAll($full_path);
            if ($command_line === '') {
                continue;
            }
            if (!is_numeric(basename($item->getPath()))) {
                continue;
            }
            yield (int)basename($item->getPath()) => (preg_replace('/\0/', ' ', $command_line) ?? $command_line);
        }
    }
}
