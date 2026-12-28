<?php

declare(strict_types=1);

namespace TelemetryCore\Exception;

use RuntimeException;
use Throwable;

final class ProfileException extends RuntimeException implements TelemetryExceptionInterface
{
    public static function directoryNotFound(string $directory): self
    {
        return new self("Profiles directory does not exist: {$directory}");
    }

    public static function unreadableFile(string $filePath): self
    {
        return new self("Cannot read profile file: {$filePath}");
    }

    public static function invalidFormat(string $filePath, ?Throwable $previous = null): self
    {
        return new self("Invalid profile structure or JSON in file: {$filePath}", 0, $previous);
    }
}
