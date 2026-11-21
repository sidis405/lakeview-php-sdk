<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The quantity is an estimate on a dry-run and the actual once the work has run.
 */
final readonly class CostMeterData
{
    use SerializesToArray;

    public function __construct(
        public string $meter,
        public int $estimatedQuantity,
        public string $unit,
    ) {}

    /**
     * Required keys have no defaults, so a missing key raises a PHP warning instead of
     * quietly becoming zero.
     *
     * @param  array<string, mixed>  $meter
     */
    public static function fromArray(array $meter): self
    {
        $wire = new WireAttributes($meter);

        return new self(
            meter: $wire->requiredString('meter'),
            estimatedQuantity: $wire->requiredInt('estimated_quantity'),
            unit: $wire->requiredString('unit'),
        );
    }
}
