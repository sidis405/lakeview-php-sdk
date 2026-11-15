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
