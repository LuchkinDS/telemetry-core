<?php

declare(strict_types=1);

namespace TelemetryCore\Contract;

use TelemetryCore\Model\{RawPayload, TelemetryPacket};

interface PayloadDecoderInterface
{
    public function getProfileId(): string;

    public function supports(RawPayload $raw): bool;

    public function decode(RawPayload $raw): TelemetryPacket;
}