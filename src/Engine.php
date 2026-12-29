<?php

declare(strict_types=1);

namespace TelemetryCore;

use Psr\EventDispatcher\EventDispatcherInterface;
use TelemetryCore\Contract\MetricProcessorInterface;
use TelemetryCore\Decoder\DecoderChain;
use TelemetryCore\Event\{TelemetryProcessedEvent, TelemetryRejectedEvent};
use TelemetryCore\Exception\DecodeException;
use TelemetryCore\Model\RawPayload;

final readonly class Engine
{
    /**
     * @param iterable<MetricProcessorInterface> $processors
     */
    public function __construct(
        private DecoderChain $decoderChain,
        private iterable $processors = [],
        private ?EventDispatcherInterface $eventDispatcher = null,
    ) {}

    public function process(RawPayload $raw): ProcessingResult
    {
        // Шаг 1: Декодируем сырой сигнал через цепочку декодеров
        try {
            $packet = $this->decoderChain->decode($raw);
        } catch (DecodeException $e) {
            $rejectedEvent = new TelemetryRejectedEvent($raw, $e->getMessage());
            $this->eventDispatcher?->dispatch($rejectedEvent);

            return new ProcessingResult(null, [$rejectedEvent]);
        }

        // Шаг 2: Прогоняем каждую метрику через фильтры шума и трансформеры
        $cleanMetrics = [];
        foreach ($packet->metrics as $name => $metric) {
            foreach ($this->processors as $processor) {
                $metric = $processor->process($metric);
                if ($metric === null) {
                    break; // Метрика отброшена фильтром как брак
                }
            }

            if ($metric !== null) {
                $cleanMetrics[$name] = $metric;
            }
        }

        $cleanPacket = $packet->withMetrics($cleanMetrics);

        // Шаг 3: Диспатчим итоговое событие PSR-14
        $processedEvent = new TelemetryProcessedEvent($cleanPacket);
        $this->eventDispatcher?->dispatch($processedEvent);

        return new ProcessingResult($cleanPacket, [$processedEvent]);
    }
}
