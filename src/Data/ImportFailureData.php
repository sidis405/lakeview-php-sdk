<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class ImportFailureData
{
    use SerializesToArray;

    public function __construct(
        public string $reason,
        public int $count,
    ) {}

    /** @param  array<string, mixed>  $failure */
    public static function fromArray(array $failure): self
    {
        $wire = new WireAttributes($failure);

        return new self(
            reason: $wire->string('reason'),
            count: $wire->int('count'),
        );
    }
}
