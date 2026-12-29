<?php

declare(strict_types=1);

namespace TelemetryCore\Event;

use TelemetryCore\Model\TelemetryPacket;

final readonly class TelemetryProcessedEvent
{
    public function __construct(
        public TelemetryPacket $packet,
    ) {}
}
