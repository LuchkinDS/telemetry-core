<?php

declare(strict_types=1);

namespace TelemetryCore\Model;

use DateTimeImmutable;

final readonly class RawPayload
{
    public function __construct(
        public string $source,
        public string $payload,
        public DateTimeImmutable $receivedAt = new DateTimeImmutable(),
    ){}
}