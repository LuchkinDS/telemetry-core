<?php

declare(strict_types=1);

namespace TelemetryCore\Tests\Decoder;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use TelemetryCore\Decoder\{DecoderChain, JsonProfileDecoder};
use TelemetryCore\Exception\DecodeException;
use TelemetryCore\Model\{Metric, RawPayload, TelemetryPacket};

#[CoversClass(DecoderChain::class)]
#[CoversClass(JsonProfileDecoder::class)]
#[CoversClass(DecodeException::class)]
#[CoversClass(RawPayload::class)]
#[CoversClass(TelemetryPacket::class)]
#[CoversClass(Metric::class)]
final class DecoderChainTest extends TestCase
{
    public function testFindsMatchingDecoderInChainAndDecodes(): void
    {
        $zigbee = new JsonProfileDecoder([
            'id' => 'zigbee2mqtt',
            'match' => ['source_regex' => '#^zigbee2mqtt/(?P<device_id>[^/]+)$#'],
            'metrics' => [['name' => 'temperature', 'path' => 'temperature', 'unit' => 'C']],
        ]);

        $tasmota = new JsonProfileDecoder([
            'id' => 'tasmota',
            'match' => ['source_regex' => '#^tele/(?P<device_id>[^/]+)/SENSOR$#'],
            'metrics' => [['name' => 'temperature', 'path' => 'DS18B20.Temperature', 'unit' => 'C']],
        ]);

        $chain = new DecoderChain([$zigbee, $tasmota]);

        $raw = new RawPayload(
            source: 'tele/boiler_1/SENSOR',
            payload: '{"DS18B20":{"Temperature":55.4}}'
        );

        $packet = $chain->decode($raw);

        self::assertSame('boiler_1', $packet->deviceId);
        self::assertSame('tasmota', $packet->profileId);
        self::assertSame(55.4, $packet->metrics['temperature']->value);
    }

    public function testThrowsExceptionWhenNoDecoderMatches(): void
    {
        $zigbee = new JsonProfileDecoder([
            'id' => 'zigbee2mqtt',
            'match' => ['source_regex' => '#^zigbee2mqtt/(?P<device_id>[^/]+)$#'],
        ]);

        $chain = new DecoderChain([$zigbee]);
        $raw = new RawPayload(source: 'unknown/topic/123', payload: '{"temp": 20}');

        $this->expectException(DecodeException::class);
        $this->expectExceptionMessage("No decoder supports payload from source 'unknown/topic/123'");

        $chain->decode($raw);
    }
}
