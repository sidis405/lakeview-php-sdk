<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use InvalidArgumentException;

/**
 * `$estimatedCost` and `$actualCost` stay null until the server attaches price
 * points.
 */
class CostEnvelopeData
{
    use SerializesToArray;

    /**
     * @param  list<CostMeterData>  $meters
     */
    public function __construct(
        public readonly array $meters,
        public readonly bool $wouldIncurOverage,
        public readonly bool $wouldCrossBudget,
        public readonly string $verdict,
        public readonly ?string $reason,
        public readonly int|float|null $estimatedCost,
        public readonly int|float|null $actualCost,
    ) {}

    /**
     * A missing `verdict` means the response was not cost-bearing, so this throws
     * rather than report a spend that was never measured.
     *
     * @param  array<string, mixed>  $cost  The document's `meta.cost`.
     */
    public static function fromArray(array $cost): self
    {
        if (! isset($cost['verdict'])) {
            throw new InvalidArgumentException(
                'Cost dry-run response is missing the cost envelope (`meta.cost`).'
            );
        }

        $meters = array_map(
            static fn (array $meter): CostMeterData => CostMeterData::fromArray($meter),
            (array) ($cost['meters'] ?? []),
        );

        return new self(
            meters: array_values($meters),
            wouldIncurOverage: (bool) ($cost['would_incur_overage'] ?? false),
            wouldCrossBudget: (bool) ($cost['would_cross_budget'] ?? false),
            verdict: (string) $cost['verdict'],
            reason: isset($cost['reason']) ? (string) $cost['reason'] : null,
            estimatedCost: $cost['estimated_cost'] ?? null,
            actualCost: $cost['actual_cost'] ?? null,
        );
    }
}
