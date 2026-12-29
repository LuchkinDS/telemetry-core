<?php

declare(strict_types=1);

namespace TelemetryCore\Processor;

use TelemetryCore\Contract\MetricProcessorInterface;
use TelemetryCore\Model\Metric;

/**
 * Фильтр допустимых диапазонов
 */
final readonly class RangeFilter implements MetricProcessorInterface
{
    public function __construct(
        private string $metricName,
        private ?float $min = null,
        private ?float $max = null,
    ) {}

    public function process(Metric $metric): ?Metric
    {
        // Пропускаем без изменений чужие метрики или нечисловые значения (например, boolean water_leak)
        if ($metric->name !== $this->metricName || (!is_int($metric->value) && !is_float($metric->value))) {
            return $metric;
        }

        if ($this->min !== null && $metric->value < $this->min) {
            return null; // Значение ниже физического предела — отбрасываем как брак
        }

        if ($this->max !== null && $metric->value > $this->max) {
            return null; // Значение выше физического предела — отбрасываем как брак
        }

        return $metric;
    }
}
