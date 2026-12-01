<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The Video whose Source has the same content hash.
 */
final readonly class DuplicateVideoData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $title,
    ) {}

    /** @param  array<array-key, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $wire = new WireAttributes($data);

        return new self(
            id: $wire->string('id'),
            title: $wire->string('title'),
        );
    }
}
