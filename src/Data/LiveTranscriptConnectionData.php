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
        return new self(
            key: (string) ($connection['key'] ?? ''),
            host: (string) ($connection['host'] ?? ''),
            port: (int) ($connection['port'] ?? 0),
            scheme: (string) ($connection['scheme'] ?? ''),
        );
    }
}
