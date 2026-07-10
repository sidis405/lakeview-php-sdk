<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use InvalidArgumentException;

/**
 * Flat DTO for the cost envelope (public-api-contract §4.4): the one shape that
 * answers "what will this spend, and may I spend it".
 *
 * It rides the JSON:API document `meta.cost` in every placement the contract
 * names: the before dry-run preview, a hard-quota denial body, and the terminal
 * Operation's actuals. The SDK reads it from a dry-run preview so a caller can
 * size an expensive upload before starting it. `$verdict` and
 * `$wouldIncurOverage` and `$wouldCrossBudget` come straight from the server's metering gate;
 * `$estimatedCost` and `$actualCost` exist in the schema but stay null until
 * price points are attached, at which point they light up with no shape change.
 */
class CostEnvelopeData
{
    use SerializesToArray;

    /**
     * @param  list<CostMeterData>  $meters  The per-meter quantity breakdown.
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
     * Flatten the `meta.cost` envelope into a flat DTO.
     *
     * The envelope always carries a `verdict`; its absence means the response was
     * not a cost-bearing one (e.g. a 200 with empty meta), so this throws rather
     * than projecting an envelope that claims a spend it never measured.
     *
     * @param  array<string, mixed>  $cost  The `meta.cost` object from the JSON:API document.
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
