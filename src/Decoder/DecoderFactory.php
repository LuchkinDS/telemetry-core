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

    /**
     * @param iterable<ProfileLoaderInterface> $loaders
     * @return PayloadDecoderInterface[]
     */
    public function createFromLoaders(iterable $loaders): array
    {
        $decoders = [];

        foreach ($loaders as $loader) {
            foreach ($this->createFromLoader($loader) as $decoder) {
                $decoders[] = $decoder;
            }
        }

        return $decoders;
    }
}
