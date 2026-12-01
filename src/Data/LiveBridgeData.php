<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The Meeting Bot of a meeting stream. `failureReason` is null unless the bot failed or was
 * turned away. `inEnglish` false means the meeting has no live transcript; captions come
 * from the recording.
 */
final readonly class LiveBridgeData
{
    use SerializesToArray;

    public function __construct(
        public string $status,
        public string $statusLabel,
        public ?string $failureReason,
        public string $platform,
        public bool $inEnglish,
    ) {}

    /** @param  array<array-key, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $wire = new WireAttributes($data);

        return new self(
            status: $wire->string('status'),
            statusLabel: $wire->string('status_label'),
            failureReason: $wire->nullableString('failure_reason'),
            platform: $wire->string('platform'),
            inEnglish: $wire->bool('in_english'),
        );
    }
}
