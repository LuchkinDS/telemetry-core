<?php

declare(strict_types=1);

namespace TelemetryCore\Event;

use TelemetryCore\Model\RawPayload;

final readonly class TelemetryRejectedEvent
{
    public function __construct(
        public RawPayload $rawPayload,
        public string $reason,
    ) {}
}
