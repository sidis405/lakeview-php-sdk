<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The quantity is an estimate on a dry-run and the actual once the work has run.
 */
class CostMeterData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $meter,
        public readonly int $estimatedQuantity,
        public readonly string $unit,
    ) {}

    /**
     * Required keys have no defaults, so a malformed envelope raises a warning
     * instead of silent zeros.
     *
     * @param  array<string, mixed>  $meter
     */
    public static function fromArray(array $meter): self
    {
        return new self(
            meter: (string) $meter['meter'],
            estimatedQuantity: (int) $meter['estimated_quantity'],
            unit: (string) $meter['unit'],
        );
    }
}
