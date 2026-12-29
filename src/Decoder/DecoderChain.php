<?php

declare(strict_types=1);

namespace TelemetryCore\Decoder;

use TelemetryCore\Contract\PayloadDecoderInterface;
use TelemetryCore\Exception\DecodeException;
use TelemetryCore\Model\{RawPayload, TelemetryPacket};

final readonly class DecoderChain
{
    /**
     * @param iterable<PayloadDecoderInterface> $decoders
     */
    public function __construct(
        private iterable $decoders = [],
    ) {}

    public function decode(RawPayload $raw): TelemetryPacket
    {
        foreach ($this->decoders as $decoder) {
            if ($decoder->supports($raw)) {
                return $decoder->decode($raw);
            }
        }

        throw DecodeException::unsupportedPayload($raw->source);
    }
}
