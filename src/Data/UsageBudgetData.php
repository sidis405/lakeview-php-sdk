<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The monthly overage budget against the projected Overage, in whole cents. `state` is `off`
 * with no budget, then `under`, `warn`, `critical` and `paused` as the projection nears it.
 */
final readonly class UsageBudgetData
{
    use SerializesToArray;

    public function __construct(
        public ?int $budgetCents,
        public int $projectedOverageCents,
        public ?int $headroomCents,
        public string $state,
    ) {}

    /** @param  array<array-key, mixed>  $data */
    public static function fromArray(array $data): self
    {
        $wire = new WireAttributes($data);

        return new self(
            budgetCents: $wire->nullableInt('budget_cents'),
            projectedOverageCents: $wire->int('projected_overage_cents'),
            headroomCents: $wire->nullableInt('headroom_cents'),
            state: $wire->string('state'),
        );
    }
}
