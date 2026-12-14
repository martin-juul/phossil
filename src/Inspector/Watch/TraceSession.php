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

namespace Phossil\Inspector\Watch;

use Phossil\Converter\Magband\MagbandWriter;
use Phossil\Inspector\Output\TraceOutput\MagbandOutput;
use Phossil\Lib\PhpProcessReader\CallTraceReader\CallTrace;

/**
 * Manages the lifecycle of a continuous trace recording within watch.
 *
 * - start(): create a new .magband file and begin recording
 * - recordSample(): write a trace sample (called each poll while active)
 * - stop(): finalize and close the .magband file
 *
 * Only one session can be active at a time per instance.
 */
final class TraceSession
{
    private ?MagbandOutput $output = null;
    private ?string $current_path = null;

    /**
     * @param string $output_dir  Directory for trace output files
     * @param int $sampling_period_us  Sampling period in microseconds for .magband header
     */
    public function __construct(
        private string $output_dir,
        private int $sampling_period_us = 10000,
    ) {
    }

    /**
     * Start a new trace recording session.
     *
     * If a session is already active, this is a no-op.
     */
    public function start(int $pid, float $timestamp): void
    {
        if ($this->output !== null) {
            return;
        }

        $date = \date('Ymd-His', (int)$timestamp);
        $ms = \sprintf('%03d', (int)(($timestamp - \floor($timestamp)) * 1000.0));
        $this->current_path = \sprintf(
            '%s/watch-trace-%d-%s.%s.magband',
            $this->output_dir,
            $pid,
            $date,
            $ms,
        );

        $stream = \fopen($this->current_path, 'wb');
        if ($stream === false) {
            throw new \RuntimeException("Failed to open trace output: {$this->current_path}");
        }

        $writer = new MagbandWriter(
            $stream,
            $this->sampling_period_us,
            has_timestamps: true,
        );
        $this->output = new MagbandOutput($writer);
    }

    /**
     * Record a trace sample. No-op if no session is active.
     */
    public function recordSample(CallTrace $call_trace): void
    {
        $this->output?->output($call_trace);
    }

    /**
     * Stop the current trace recording session.
     *
     * Finalizes the .magband file (checkpoint + segment end). When the session
     * was opened but no sample was ever recorded — e.g. ENTER fired and
     * `--oneshot` terminated the watch loop on the next poll, before the
     * first sample could be taken — the trace file would otherwise be left
     * at zero bytes. In that case we drop the empty file so the output
     * directory does not accumulate inert artifacts.
     */
    public function stop(): void
    {
        if ($this->output === null) {
            return;
        }
        $had_samples = $this->output->hasSamples();
        $this->output->finish();
        $this->output = null;
        if (!$had_samples && $this->current_path !== null) {
            @\unlink($this->current_path);
            $this->current_path = null;
        }
    }

    public function isActive(): bool
    {
        return $this->output !== null;
    }

    /**
     * Path of the current (or most recently completed) trace file.
     */
    public function getCurrentPath(): ?string
    {
        return $this->current_path;
    }
}
