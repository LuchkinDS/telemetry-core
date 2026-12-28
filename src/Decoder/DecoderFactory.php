<?php

declare(strict_types=1);

namespace TelemetryCore\Decoder;

use TelemetryCore\Contract\{PayloadDecoderInterface, ProfileLoaderInterface};

final readonly class DecoderFactory
{
    /**
     * @return PayloadDecoderInterface[]
     */
    public function createFromLoader(ProfileLoaderInterface $loader): array
    {
        $decoders = [];

        foreach ($loader->load() as $profileConfig) {
            $decoders[] = new JsonProfileDecoder($profileConfig);
        }

        return $decoders;
    }
}
