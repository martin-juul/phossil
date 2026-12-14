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

use Phossil\Lib\PhpProcessReader\CallTraceReader\CallTrace;
/** @var CallTrace $call_trace */
/** @var array<string, string>|null $annotations */
?>
<?php foreach ($call_trace->call_frames as $depth => $frame): ?>
<?= $depth ?> <?= $frame->getFullyQualifiedFunctionName() ?> <?= $frame->file_name ?>:<?= $frame->getLineno(), "\n" ?>
<?php endforeach ?>
<?php foreach ($annotations ?? [] as $key => $value): ?>
# <?= $key ?> = <?= $value, "\n" ?>
<?php endforeach ?>
<?= "\n" ?>
