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

namespace Phossil\Inspector\Daemon\Reader\Controller;

use Phossil\Inspector\Daemon\AutoContextRecoveringInterface;
use Phossil\Inspector\Daemon\Dispatcher\TargetProcessDescriptor;
use Phossil\Inspector\Daemon\Reader\Protocol\Message\DetachWorkerMessage;
use Phossil\Inspector\Daemon\Reader\Protocol\Message\TraceMessage;
use Phossil\Inspector\Daemon\Reader\Protocol\Message\AttachMessage;
use Phossil\Inspector\Daemon\Reader\Protocol\Message\SetSettingsMessage;
use Phossil\Inspector\Daemon\Reader\Protocol\PhpReaderControllerProtocolInterface;
use Phossil\Inspector\Settings\GetTraceSettings\GetTraceSettings;
use Phossil\Inspector\Settings\OutputSettings\OutputSettings;
use Phossil\Inspector\Settings\TraceLoopSettings\TraceLoopSettings;

final class PhpReaderController implements PhpReaderControllerInterface
{
    private ?SetSettingsMessage $settings_already_sent = null;
    private ?AttachMessage $attach_already_sent = null;

    /**
     * @param AutoContextRecoveringInterface<PhpReaderControllerProtocol> $auto_context_recovering
     */
    public function __construct(
        private AutoContextRecoveringInterface $auto_context_recovering,
    ) {
        $this->auto_context_recovering->onRecover(
            function () {
                if ($this->settings_already_sent !== null) {
                    $this->auto_context_recovering
                        ->getContext()
                        ->getProtocol()
                        ->sendSettings($this->settings_already_sent)
                    ;
                }
                if ($this->attach_already_sent !== null) {
                    $this->auto_context_recovering
                        ->getContext()
                        ->getProtocol()
                        ->sendAttach($this->attach_already_sent)
                    ;
                }
            }
        );
    }

    #[\Override]
    public function start(): void
    {
        $this->auto_context_recovering->getContext()->start();
    }

    #[\Override]
    public function isRunning(): bool
    {
        return $this->auto_context_recovering->getContext()->isRunning();
    }

    #[\Override]
    public function sendSettings(
        TraceLoopSettings $loop_settings,
        GetTraceSettings $get_trace_settings,
        ?OutputSettings $output_settings = null,
    ): void {
        $settings_message = new SetSettingsMessage(
            $loop_settings,
            $get_trace_settings,
            $output_settings,
        );
        $this->auto_context_recovering->withAutoRecover(
            function (PhpReaderControllerProtocolInterface $protocol) use ($settings_message) {
                $protocol->sendSettings($settings_message);
                $this->settings_already_sent = $settings_message;
            },
            'failed on sending settings to worker'
        );
    }

    #[\Override]
    public function sendAttach(TargetProcessDescriptor $process_descriptor): void
    {
        $attach_message = new AttachMessage($process_descriptor);
        $this->auto_context_recovering->withAutoRecover(
            function (PhpReaderControllerProtocolInterface $protocol) use ($attach_message) {
                $protocol->sendAttach($attach_message);
                $this->attach_already_sent = $attach_message;
            },
            'failed on attaching worker'
        );
    }

    #[\Override]
    public function receiveTraceOrDetachWorker(): TraceMessage|DetachWorkerMessage
    {
        return $this->auto_context_recovering->withAutoRecover(
            function (PhpReaderControllerProtocolInterface $protocol): TraceMessage|DetachWorkerMessage {
                $message = $protocol->receiveTraceOrDetachWorker();
                if ($message instanceof DetachWorkerMessage) {
                    $this->attach_already_sent = null;
                }
                return $message;
            },
            'failed to receive trace or detach worker'
        );
    }
}
