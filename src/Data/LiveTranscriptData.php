<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class LiveTranscriptData
{
    use SerializesToArray;

    public function __construct(
        public string $channel,
        public string $event,
        public LiveTranscriptConnectionData $connection,
    ) {}

    /** @param  array<string, mixed>  $transcript */
    public static function fromArray(array $transcript): self
    {
        $wire = new WireAttributes($transcript);

        /** @var array<string, mixed> $connection */
        $connection = is_array($wire->raw('connection'))
            ? $transcript['connection']
            : [];

        return new self(
            channel: $wire->string('channel'),
            event: $wire->string('event'),
            connection: LiveTranscriptConnectionData::fromArray($connection),
        );
    }
}
