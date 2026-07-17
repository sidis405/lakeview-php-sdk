<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Public Reverb connection coordinates for a live transcript channel.
 */
class LiveTranscriptConnectionData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $key,
        public readonly string $host,
        public readonly int $port,
        public readonly string $scheme,
    ) {}

    /**
     * @param  array<string, mixed>  $connection
     */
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
