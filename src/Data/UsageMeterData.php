<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Usage of one Meter this billing period, in the Meter's own unit. A null `cap` means
 * unlimited; `projected` is null for storage and while nothing has been used.
 */
final readonly class UsageMeterData
{
    use SerializesToArray;

    public function __construct(
        public string $label,
        public string $meter,
        public int $used,
        public ?int $cap,
        public bool $unlimited,
        public ?int $projected,
        public bool $projectedOverage,
    ) {}

    /** @param  array<array-key, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $wire = new WireAttributes($data);

        return new self(
            label: $wire->string('label'),
            meter: $wire->string('meter'),
            used: $wire->int('used'),
            cap: $wire->nullableInt('cap'),
            unlimited: $wire->bool('unlimited'),
            projected: $wire->nullableInt('projected'),
            projectedOverage: $wire->bool('projected_overage'),
        );
    }
}
