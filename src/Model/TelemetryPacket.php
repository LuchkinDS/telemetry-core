<?php

declare(strict_types=1);

namespace TelemetryCore\Model;

use DateTimeImmutable;

final readonly class TelemetryPacket
{
    /**
     * @param array<string, Metric> $metrics
     */
    public function __construct(
        public string $deviceId,
        public string $profileId,
        public array $metrics,
        public DateTimeImmutable $timestamp,
        public array $meta = [],
    ) {}

    /**
     * @param array<string, Metric> $metrics
     */
    public function withMetrics(array $metrics): self
    {
        return new self(
            deviceId: $this->deviceId,
            profileId: $this->profileId,
            metrics: $metrics,
            timestamp: $this->timestamp,
            meta: $this->meta,
        );
    }
}