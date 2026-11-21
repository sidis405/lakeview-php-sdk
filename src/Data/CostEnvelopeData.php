<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use InvalidArgumentException;

/**
 * `$estimatedCost` and `$actualCost` are null until the server has prices to attach.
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
     * Throws when `verdict` is missing: that response carried no cost, and returning zeros
     * would report a spend that was never measured.
     *
     * @param  array<string, mixed>  $cost  The document's `meta.cost`.
     */
    public static function fromArray(array $cost): self
    {
        $wire = new WireAttributes($cost);

        if (! $wire->has('verdict')) {
            throw new InvalidArgumentException(
                'Cost dry-run response is missing the cost envelope (`meta.cost`).'
            );
        }

        $meters = array_map(
            CostMeterData::fromArray(...),
            $wire->array('meters'),
        );

        return new self(
            meters: array_values($meters),
            wouldIncurOverage: $wire->bool('would_incur_overage'),
            wouldCrossBudget: $wire->bool('would_cross_budget'),
            verdict: $wire->requiredString('verdict'),
            reason: $wire->nullableString('reason'),
            estimatedCost: $wire->raw('estimated_cost'),
            actualCost: $wire->raw('actual_cost'),
        );
    }
}
