<?php

declare(strict_types=1);

namespace TelemetryCore\Tests;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Psr\EventDispatcher\EventDispatcherInterface;
use TelemetryCore\{Engine, ProcessingResult};
use TelemetryCore\Decoder\{DecoderChain, JsonProfileDecoder};
use TelemetryCore\Event\{TelemetryProcessedEvent, TelemetryRejectedEvent};
use TelemetryCore\Exception\DecodeException;
use TelemetryCore\Model\{Metric, RawPayload, TelemetryPacket};
use TelemetryCore\Processor\{RangeFilter, ScaleTransformer};

#[CoversClass(Engine::class)]
#[CoversClass(ProcessingResult::class)]
#[CoversClass(DecoderChain::class)]
#[CoversClass(JsonProfileDecoder::class)]
#[CoversClass(RangeFilter::class)]
#[CoversClass(ScaleTransformer::class)]
#[CoversClass(TelemetryProcessedEvent::class)]
#[CoversClass(TelemetryRejectedEvent::class)]
#[CoversClass(TelemetryPacket::class)]
#[CoversClass(RawPayload::class)]
#[CoversClass(Metric::class)]
#[CoversClass(DecodeException::class)]
final class EngineTest extends TestCase
{
    public function testFullPipelineDecodesFiltersCalibratesAndDispatchesEvent(): void
    {
        $decoder = new JsonProfileDecoder([
            'id' => 'custom_esp',
            'match' => ['source_regex' => '#^sensors/(?P<device_id>[^/]+)$#'],
            'metrics' => [
                ['name' => 'temperature', 'path' => 'temp_raw', 'unit' => 'C'],
                ['name' => 'spike_temp', 'path' => 'faulty_temp', 'unit' => 'C'],
            ],
        ]);

        // Простейший анонимный PSR-14 EventDispatcher для перехвата событий в тесте
        $dispatchedEvents = [];
        $dispatcher = new class ($dispatchedEvents) implements EventDispatcherInterface {
            /** @param list<object> $events */
            public function __construct(private array &$events) {}

            public function dispatch(object $event): object
            {
                $this->events[] = $event;
                return $event;
            }
        };

        $engine = new Engine(
            decoderChain: new DecoderChain([$decoder]),
            processors: [
                new ScaleTransformer('temperature', multiplier: 0.1),     // 245 -> 24.5
                new RangeFilter('temperature', min: -40.0, max: 85.0),    // 24.5 проходит
                new RangeFilter('spike_temp', min: -40.0, max: 85.0),     // -127.0 отбрасывается
            ],
            eventDispatcher: $dispatcher,
        );

        $raw = new RawPayload(
            source: 'sensors/greenhouse_1',
            payload: '{"temp_raw": 245, "faulty_temp": -127.0}'
        );

        $result = $engine->process($raw);

        // Проверяем итоговый пакет
        self::assertNotNull($result->packet);
        self::assertSame('greenhouse_1', $result->packet->deviceId);
        self::assertCount(1, $result->packet->metrics);
        self::assertSame(24.5, $result->packet->metrics['temperature']->value);
        self::assertArrayNotHasKey('spike_temp', $result->packet->metrics);

        // Проверяем, что событие PSR-14 сгенерировалось и ушло в диспетчер
        self::assertCount(1, $dispatchedEvents);
        self::assertInstanceOf(TelemetryProcessedEvent::class, $dispatchedEvents[0]);
        self::assertSame($result->packet, $dispatchedEvents[0]->packet);
    }

    public function testDispatchesRejectedEventWhenPayloadCannotBeDecoded(): void
    {
        $engine = new Engine(decoderChain: new DecoderChain([]));
        $raw = new RawPayload(source: 'unknown/topic', payload: '{}');

        $result = $engine->process($raw);

        self::assertNull($result->packet);
        self::assertCount(1, $result->events);
        self::assertInstanceOf(TelemetryRejectedEvent::class, $result->events[0]);
    }
}
