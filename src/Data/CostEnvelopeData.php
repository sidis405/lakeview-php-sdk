<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use InvalidArgumentException;

/**
 * `$estimatedCost` and `$actualCost` stay null until the server attaches price
 * points.
 */
final readonly class CostEnvelopeData
{
    use SerializesToArray;

    /**
     * @param  list<CostMeterData>  $meters
     */
    public function __construct(
        public array $meters,
        public bool $wouldIncurOverage,
        public bool $wouldCrossBudget,
        public string $verdict,
        public ?string $reason,
        public int|float|null $estimatedCost,
        public int|float|null $actualCost,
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
            CostMeterData::fromArray(...),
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
