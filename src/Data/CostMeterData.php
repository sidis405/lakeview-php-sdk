<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for a single line of the cost envelope's meter breakdown.
 *
 * Projects one entry of the server's `meta.cost.meters` list (public-api-contract
 * §4.4): which meter the action draws on and how much of it, in the meter's own
 * base unit (e.g. `storage.bytes` measured in `byte`). The quantity is an estimate
 * for a dry-run and the actuals once the work has run.
 */
class CostMeterData extends Data
{
    public function __construct(
        public readonly string $meter,
        public readonly int $estimatedQuantity,
        public readonly string $unit,
    ) {}

    /**
     * Flatten one wire meter object (`meter`, `estimated_quantity`, `unit`) into
     * a flat DTO. Required keys are dereferenced directly so a malformed envelope
     * surfaces loudly rather than projecting silent zero defaults.
     *
     * @param  array<string, mixed>  $meter  One entry of the `meta.cost.meters` list.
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
