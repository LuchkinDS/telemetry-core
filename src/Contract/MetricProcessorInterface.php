<?php

declare(strict_types=1);

namespace TelemetryCore\Contract;

use TelemetryCore\Model\Metric;

interface MetricProcessorInterface
{
    /**
     * Обрабатывает метрику.
     * Возвращает обновлённую Metric или null, если значение признано браком и должно быть отброшено.
     */
    public function process(Metric $metric): ?Metric;
}
