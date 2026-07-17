<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Subscription coordinates for diarized utterances from a live stream.
 */
class LiveTranscriptData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $channel,
        public readonly string $event,
        public readonly LiveTranscriptConnectionData $connection,
    ) {}

    /**
     * @param  array<string, mixed>  $transcript
     */
    public static function fromArray(array $transcript): self
    {
        /** @var array<string, mixed> $connection */
        $connection = is_array($transcript['connection'] ?? null)
            ? $transcript['connection']
            : [];

        return new self(
            channel: (string) ($transcript['channel'] ?? ''),
            event: (string) ($transcript['event'] ?? ''),
            connection: LiveTranscriptConnectionData::fromArray($connection),
        );
    }
}
