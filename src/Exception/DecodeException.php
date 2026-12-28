<?php

declare(strict_types=1);

namespace TelemetryCore\Exception;

use RuntimeException;
use Throwable;

final class DecodeException extends RuntimeException implements TelemetryExceptionInterface
{
    public static function invalidPayload(string $profileId, ?Throwable $previous = null): self
    {
        return new self("Failed to decode payload using profile '{$profileId}'", 0, $previous);
    }
}
