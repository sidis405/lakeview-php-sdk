<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

class AccountOverageBudgetData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $id,
        public readonly ?int $budgetCents,
        public readonly int $projectedOverageCents,
        public readonly ?int $headroomCents,
        public readonly string $state,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            id: (string) ($data['id'] ?? ''),
            budgetCents: isset($attrs['budget_cents']) ? (int) $attrs['budget_cents'] : null,
            projectedOverageCents: (int) ($attrs['projected_overage_cents'] ?? 0),
            headroomCents: isset($attrs['headroom_cents']) ? (int) $attrs['headroom_cents'] : null,
            state: (string) ($attrs['state'] ?? ''),
        );
    }
}
