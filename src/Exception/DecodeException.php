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

    public static function unsupportedPayload(string $source, ?Throwable $previous = null): self
    {
        return new self("No decoder supports payload from source '{$source}'", 0, $previous);
    }
}
