# Telemetry Core

Framework-agnostic PHP 8.2+ library for normalizing, filtering, and calibrating IoT telemetry payloads with PSR-14 event dispatching.

## Installation

```bash
composer require luchkinds/telemetry-core
```

## Quick Start

```php
use TelemetryCore\Decoder\{DecoderChain, DecoderFactory};
use TelemetryCore\Engine;
use TelemetryCore\Model\RawPayload;
use TelemetryCore\Processor\{RangeFilter, ScaleTransformer};
use TelemetryCore\Profile\JsonFileProfileLoader;

// 1. Load built-in or custom device JSON profiles
\$loader = new JsonFileProfileLoader(__DIR__ . '/vendor/luchkinds/telemetry-core/profiles');
decoders = (new DecoderFactory())->createFromLoader(loader);

// 2. Configure the processing pipeline
\$engine = new Engine(
    decoderChain: new DecoderChain(\$decoders),
    processors: [
        new ScaleTransformer('temperature', multiplier: 0.1),
        new RangeFilter('temperature', min: -40.0, max: 85.0),
    ],
);

// 3. Process incoming raw payload
result = engine->process(new RawPayload(
    source: 'zigbee2mqtt/kitchen_sensor',
    payload: '{"temperature": 235, "humidity": 48}'
));

if (\$result->packet !== null) {
    echo \$result->packet->metrics['temperature']->value; // 23.5
}
```
