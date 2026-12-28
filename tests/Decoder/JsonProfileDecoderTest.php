<?php

declare(strict_types=1);

namespace TelemetryCore\Tests\Decoder;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use TelemetryCore\Decoder\{DecoderFactory, JsonProfileDecoder};
use TelemetryCore\Exception\DecodeException;
use TelemetryCore\Model\{Metric, RawPayload, TelemetryPacket};
use TelemetryCore\Profile\JsonFileProfileLoader;

#[CoversClass(JsonProfileDecoder::class)]
#[CoversClass(DecoderFactory::class)]
#[CoversClass(JsonFileProfileLoader::class)]
#[CoversClass(DecodeException::class)]
#[CoversClass(RawPayload::class)]
#[CoversClass(TelemetryPacket::class)]
#[CoversClass(Metric::class)]
final class JsonProfileDecoderTest extends TestCase
{
    public function testDecodesNestedPayloadAndIgnoresMissingMetrics(): void
    {
        $decoder = new JsonProfileDecoder([
            'id' => 'tasmota_sensor',
            'match' => [
                'source_regex' => '#^tele/(?P<device_id>[^/]+)/SENSOR$#',
            ],
            'metrics' => [
                ['name' => 'temperature', 'path' => 'DS18B20.Temperature', 'unit' => 'C'],
                ['name' => 'humidity', 'path' => 'AM2301.Humidity', 'unit' => '%'], // Этого датчика нет в пакете
            ],
        ]);

        $raw = new RawPayload(
            source: 'tele/boiler_esp/SENSOR',
            payload: '{"Time":"2026-12-28T10:00:00","DS18B20":{"Temperature":64.2}}'
        );

        self::assertTrue($decoder->supports($raw));

        $packet = $decoder->decode($raw);

        self::assertSame('boiler_esp', $packet->deviceId);
        self::assertSame('tasmota_sensor', $packet->profileId);
        self::assertCount(1, $packet->metrics);
        self::assertSame(64.2, $packet->metrics['temperature']->value);
        self::assertArrayNotHasKey('humidity', $packet->metrics);
    }

    public function testDoesNotSupportUnmatchedSource(): void
    {
        $decoder = new JsonProfileDecoder([
            'id' => 'zigbee2mqtt',
            'match' => ['source_regex' => '#^zigbee2mqtt/(?P<device_id>[^/]+)$#'],
        ]);

        $raw = new RawPayload(source: '/devices/wb-msw/controls/Temperature', payload: '22.5');

        self::assertFalse($decoder->supports($raw));
    }

    public function testThrowsDecodeExceptionOnCorruptedPayload(): void
    {
        $decoder = new JsonProfileDecoder([
            'id' => 'zigbee2mqtt',
            'match' => ['source_regex' => '#^zigbee2mqtt/(?P<device_id>[^/]+)$#'],
        ]);

        $raw = new RawPayload(
            source: 'zigbee2mqtt/sensor_1',
            payload: '{"temperature": 22.5, corrupted...'
        );

        $this->expectException(DecodeException::class);
        $this->expectExceptionMessage("Failed to decode payload using profile 'zigbee2mqtt'");

        $decoder->decode($raw);
    }

    public function testLoadsAndDecodesFromBuiltInZigbeeProfile(): void
    {
        $loader = new JsonFileProfileLoader(__DIR__ . '/../../profiles');
        $decoders = (new DecoderFactory())->createFromLoader($loader);

        self::assertCount(1, $decoders);

        $raw = new RawPayload(
            source: 'zigbee2mqtt/kitchen_leak_sensor',
            payload: '{"temperature": 23.4, "water_leak": false, "battery": 97}'
        );

        $packet = $decoders[0]->decode($raw);

        self::assertSame('kitchen_leak_sensor', $packet->deviceId);
        self::assertSame(23.4, $packet->metrics['temperature']->value);
        self::assertFalse($packet->metrics['water_leak']->value);
        self::assertSame(97, $packet->meta['battery']);
    }
}
