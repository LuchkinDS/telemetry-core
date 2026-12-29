<?php

declare(strict_types=1);

namespace TelemetryCore\Tests\Processor;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use TelemetryCore\Model\Metric;
use TelemetryCore\Processor\{RangeFilter, ScaleTransformer};

#[CoversClass(RangeFilter::class)]
#[CoversClass(ScaleTransformer::class)]
#[CoversClass(Metric::class)]
final class MetricProcessorsTest extends TestCase
{
    public function testRangeFilterDropsOutOfBoundsValues(): void
    {
        $filter = new RangeFilter(metricName: 'temperature', min: -50.0, max: 80.0);

        // Сбойное значение DS18B20 (-127°C) отбрасывается
        self::assertNull($filter->process(new Metric('temperature', -127.0, 'C')));

        // Нормальное значение проходит
        $valid = new Metric('temperature', 24.5, 'C');
        self::assertSame($valid, $filter->process($valid));

        // Другая метрика (humidity = 95%) не затрагивается фильтром температуры
        $humidity = new Metric('humidity', 95, '%');
        self::assertSame($humidity, $filter->process($humidity));
    }

    public function testScaleTransformerCalibratesAndChangesUnit(): void
    {
        // Переводим милливольты в вольты (умножаем на 0.001)
        $transformer = new ScaleTransformer(
            metricName: 'voltage',
            multiplier: 0.001,
            newUnit: 'V',
        );

        $result = $transformer->process(new Metric('voltage', 3150, 'mV'));

        self::assertNotNull($result);
        self::assertSame(3.15, $result->value);
        self::assertSame('V', $result->unit);
    }
}
