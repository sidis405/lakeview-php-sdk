<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class LiveTranscriptConnectionData
{
    use SerializesToArray;

    public function __construct(
        public string $key,
        public string $host,
        public int $port,
        public string $scheme,
    ) {}

    /** @param  array<string, mixed>  $connection */
    public static function fromArray(array $connection): self
    {
        $wire = new WireAttributes($connection);

        return new self(
            key: $wire->string('key'),
            host: $wire->string('host'),
            port: $wire->int('port'),
            scheme: $wire->string('scheme'),
        );
    }
}
