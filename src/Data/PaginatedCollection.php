<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * A typed wrapper over a JSON:API list response.
 *
 * The frozen `/api/v1` contract defines no pagination: no list operation takes a
 * page or cursor parameter, and no list response envelope carries a `links` or
 * pagination `meta` object — every list endpoint returns a single complete page
 * under `data`. So this wrapper carries just the hydrated `items`; there is no
 * next/prev cursor to expose because the contract cannot emit one.
 *
 * The class and its `fromJsonApi` entry point are kept as the list seam so that
 * additive v1 growth can reintroduce pagination fields here — without touching
 * call sites — once the contract actually defines them.
 *
 * @template TItem
 */
class PaginatedCollection
{
    /**
     * @param  array<TItem>  $items  Flat DTOs hydrated from `data[*]`.
     */
    public function __construct(
        public readonly array $items,
    ) {}

    /**
     * Hydrate a collection from a JSON:API list response payload.
     *
     * Each `data[*]` resource object is passed to `$itemFactory` to produce a
     * typed DTO.
     *
     * @param  array<string, mixed>  $payload  The full decoded response body.
     * @param  callable(array<string, mixed>): mixed  $itemFactory  Factory for each resource object.
     */
    public static function fromJsonApi(array $payload, callable $itemFactory): self
    {
        $items = array_map($itemFactory, (array) ($payload['data'] ?? []));

        return new self(items: $items);
    }
}
