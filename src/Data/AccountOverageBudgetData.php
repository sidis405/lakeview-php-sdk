<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class AccountOverageBudgetData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public ?int $budgetCents,
        public int $projectedOverageCents,
        public ?int $headroomCents,
        public string $state,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = new WireAttributes((array) ($data['attributes'] ?? []));

        return new self(
            id: (string) ($data['id'] ?? ''),
            budgetCents: $attrs->nullableInt('budget_cents'),
            projectedOverageCents: $attrs->int('projected_overage_cents'),
            headroomCents: $attrs->nullableInt('headroom_cents'),
            state: $attrs->string('state'),
        );
    }
}
