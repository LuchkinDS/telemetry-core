<?php

declare(strict_types=1);

namespace TelemetryCore\Profile;

use JsonException;
use TelemetryCore\Contract\ProfileLoaderInterface;
use TelemetryCore\Exception\ProfileException;

final readonly class JsonFileProfileLoader implements ProfileLoaderInterface
{
    public function __construct(
        private string $directory,
    ) {}

    public function load(): iterable
    {
        if (!is_dir($this->directory)) {
            throw ProfileException::directoryNotFound($this->directory);
        }

        $files = glob(rtrim($this->directory, '/') . '/*.json') ?: [];

        foreach ($files as $file) {
            $content = file_get_contents($file);
            if ($content === false) {
                throw ProfileException::unreadableFile($file);
            }

            try {
                $config = json_decode($content, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $e) {
                throw ProfileException::invalidFormat($file, $e);
            }

            if (!is_array($config) || !isset($config['id'])) {
                throw ProfileException::invalidFormat($file);
            }

            yield $config;
        }
    }
}
