<?php

declare(strict_types=1);

namespace TelemetryCore\Tests\Decoder;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use TelemetryCore\Contract\ProfileLoaderInterface;
use TelemetryCore\Decoder\{DecoderFactory, JsonProfileDecoder};

#[CoversClass(DecoderFactory::class)]
#[CoversClass(JsonProfileDecoder::class)]
final class DecoderFactoryTest extends TestCase
{
    public function testCreatesDecodersFromMultipleLoaders(): void
    {
        $builtInLoader = new class implements ProfileLoaderInterface {
            public function load(): iterable
            {
                yield [
                    'id' => 'zigbee2mqtt',
                    'match' => ['source_regex' => '#^zigbee2mqtt/(?P<device_id>[^/]+)$#'],
                ];
            }
        };

        $customLoader = new class implements ProfileLoaderInterface {
            public function load(): iterable
            {
                yield [
                    'id' => 'tasmota',
                    'match' => ['source_regex' => '#^tele/(?P<device_id>[^/]+)/SENSOR$#'],
                ];
                yield [
                    'id' => 'wirenboard',
                    'match' => ['source_regex' => '#^/devices/(?P<device_id>[^/]+)#'],
                ];
            }
        };

        $factory = new DecoderFactory();
        $decoders = $factory->createFromLoaders([$builtInLoader, $customLoader]);

        self::assertCount(3, $decoders);
        self::assertSame('zigbee2mqtt', $decoders[0]->getProfileId());
        self::assertSame('tasmota', $decoders[1]->getProfileId());
        self::assertSame('wirenboard', $decoders[2]->getProfileId());
    }

    public function testReturnsEmptyArrayWhenNoLoadersPassed(): void
    {
        $factory = new DecoderFactory();

        self::assertSame([], $factory->createFromLoaders([]));
    }
}
