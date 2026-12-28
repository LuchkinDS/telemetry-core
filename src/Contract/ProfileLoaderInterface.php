<?php

declare(strict_types=1);

namespace TelemetryCore\Contract;

interface ProfileLoaderInterface
{
    /**
     * Возвращает список распарсенных конфигураций профилей.
     *
     * @return iterable<array<string, mixed>>
     */
    public function load(): iterable;
}