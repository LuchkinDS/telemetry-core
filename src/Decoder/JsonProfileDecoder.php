<?php

declare(strict_types=1);

namespace TelemetryCore\Decoder;

use JsonException;
use TelemetryCore\Contract\PayloadDecoderInterface;
use TelemetryCore\Model\{Metric, RawPayload, TelemetryPacket};
use TelemetryCore\Exception\DecodeException;

final readonly class JsonProfileDecoder implements PayloadDecoderInterface
{
    /**
     * @param array<string, mixed> $profile
     */
    public function __construct(
        private array $profile,
    ) {}

    public function getProfileId(): string
    {
        return $this->profile['id'];
    }

    public function supports(RawPayload $raw): bool
    {
        $regex = $this->profile['match']['source_regex'] ?? null;

        return $regex !== null && preg_match($regex, $raw->source) === 1;
    }

    public function decode(RawPayload $raw): TelemetryPacket
    {
        preg_match($this->profile['match']['source_regex'], $raw->source, $sourceMatches);
        try {
            $data = json_decode($raw->payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw DecodeException::invalidPayload($this->getProfileId(), $e);
        }

        if (!is_array($data)) {
            throw DecodeException::invalidPayload($this->getProfileId());
        }

        $metrics = [];
        foreach ($this->profile['metrics'] ?? [] as $rule) {
            $value = $this->extractByPath($data, $rule['path']);
            if ($value !== null) {
                $metrics[$rule['name']] = new Metric(
                    name: $rule['name'],
                    value: $value,
                    unit: $rule['unit'] ?? null,
                );
            }
        }

        $meta = [];
        foreach ($this->profile['meta'] ?? [] as $metaName => $path) {
            $value = $this->extractByPath($data, $path);
            if ($value !== null) {
                $meta[$metaName] = $value;
            }
        }

        return new TelemetryPacket(
            deviceId: $sourceMatches['device_id'] ?? 'unknown',
            profileId: $this->getProfileId(),
            metrics: $metrics,
            timestamp: $raw->receivedAt,
            meta: $meta,
        );
    }

    /**
     * @param array<string, mixed> $data
     */
    private function extractByPath(array $data, string $path): mixed
    {
        $current = $data;
        foreach (explode('.', $path) as $segment) {
            if (!is_array($current) || !array_key_exists($segment, $current)) {
                return null;
            }
            $current = $current[$segment];
        }

        return $current;
    }
}
