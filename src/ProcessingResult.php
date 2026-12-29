<?php

declare(strict_types=1);

namespace TelemetryCore;

use TelemetryCore\Model\TelemetryPacket;

final readonly class ProcessingResult
{
    /**
     * @param list<object> $events
     */
    public function __construct(
        public ?TelemetryPacket $packet,
        public array $events = [],
    ) {}
}
