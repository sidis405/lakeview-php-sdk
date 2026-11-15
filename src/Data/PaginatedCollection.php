<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * The v1 contract has no pagination: every list returns one complete page. This
 * class is kept so pagination fields can be added later without touching call
 * sites.
 *
 * @template TItem
 */
final readonly class PaginatedCollection
{
    /**
     * @param  array<TItem>  $items
     */
    public function __construct(
        public array $items,
    ) {}

    /**
     * @param  array<string, mixed>  $payload
     * @param  callable(array<string, mixed>): mixed  $itemFactory
     * @return self<mixed>
     */
    public static function fromJsonApi(array $payload, callable $itemFactory): self
    {
        $items = array_map($itemFactory, (array) ($payload['data'] ?? []));

        return new self(items: $items);
    }
}
