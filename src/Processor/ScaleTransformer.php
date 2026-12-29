<?php

declare(strict_types=1);

namespace TelemetryCore\Processor;

use TelemetryCore\Contract\MetricProcessorInterface;
use TelemetryCore\Model\Metric;

final readonly class ScaleTransformer implements MetricProcessorInterface
{
    public function __construct(
        private string $metricName,
        private float $multiplier = 1.0,
        private float $offset = 0.0,
        private ?string $newUnit = null,
    ) {}

    public function process(Metric $metric): ?Metric
    {
        if ($metric->name !== $this->metricName || (!is_int($metric->value) && !is_float($metric->value))) {
            return $metric;
        }

        $calibratedValue = round(($metric->value * $this->multiplier) + $this->offset, 6);

        return new Metric(
            name: $metric->name,
            value: $calibratedValue,
            unit: $this->newUnit ?? $metric->unit,
        );
    }
}
