<?php

declare(strict_types=1);

namespace TelemetryCore\Model;

final readonly class Metric
{
    public function __construct(
        public string $name,
        public float|int|bool|string $value,
        public ?string $unit = null,
    ) {}
}