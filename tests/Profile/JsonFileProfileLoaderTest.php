<?php

declare(strict_types=1);

namespace TelemetryCore\Tests\Profile;

use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use TelemetryCore\Exception\ProfileException;
use TelemetryCore\Profile\JsonFileProfileLoader;

#[CoversClass(JsonFileProfileLoader::class)]
#[CoversClass(ProfileException::class)]
final class JsonFileProfileLoaderTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/telemetry_core_test_' . uniqid();
        mkdir($this->tempDir, 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            array_map('unlink', glob($this->tempDir . '/*') ?: []);
            rmdir($this->tempDir);
        }
    }

    public function testThrowsExceptionWhenDirectoryDoesNotExist(): void
    {
        $loader = new JsonFileProfileLoader('/non/existent/directory');

        $this->expectException(ProfileException::class);
        $this->expectExceptionMessage('Profiles directory does not exist');

        // iterator_to_array нужен, так как load() использует yield (генератор)
        iterator_to_array($loader->load());
    }

    public function testThrowsExceptionOnInvalidJsonSyntax(): void
    {
        file_put_contents($this->tempDir . '/broken.json', '{ "id": "broken", invalid_json }');

        $loader = new JsonFileProfileLoader($this->tempDir);

        $this->expectException(ProfileException::class);
        $this->expectExceptionMessage('Invalid profile structure or JSON');

        iterator_to_array($loader->load());
    }

    public function testThrowsExceptionWhenProfileMissesId(): void
    {
        file_put_contents($this->tempDir . '/no_id.json', '{"match": {"source_regex": "#^test/#"}}');

        $loader = new JsonFileProfileLoader($this->tempDir);

        $this->expectException(ProfileException::class);

        iterator_to_array($loader->load());
    }
}
