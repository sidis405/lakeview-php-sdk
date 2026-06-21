<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * A generic paginated collection read from a JSON:API list response.
 *
 * Pagination links and meta are read off the top-level `links` and `meta`
 * objects in the response envelope. Consumers read `$page->nextUrl` to build
 * the next-page request, rather than constructing URLs themselves. All link
 * and meta fields are nullable so this wrapper works for both paginated and
 * non-paginated list responses.
 *
 * @template TItem
 */
class PaginatedCollection
{
    /**
     * @param  array<TItem>  $items  Flat DTOs hydrated from `data[*]`.
     * @param  ?string  $nextUrl  `links.next` cursor/page URL, or null on the last page.
     * @param  ?string  $prevUrl  `links.prev` cursor/page URL, or null on the first page.
     * @param  ?string  $firstUrl  `links.first`, if the API emits it.
     * @param  ?string  $lastUrl  `links.last`, if the API emits it.
     * @param  ?int  $total  `meta.total`, if the API emits it.
     * @param  ?int  $perPage  `meta.per_page`, if the API emits it.
     * @param  ?int  $currentPage  `meta.current_page`, if the API emits it.
     */
    public function __construct(
        public readonly array $items,
        public readonly ?string $nextUrl,
        public readonly ?string $prevUrl,
        public readonly ?string $firstUrl,
        public readonly ?string $lastUrl,
        public readonly ?int $total,
        public readonly ?int $perPage,
        public readonly ?int $currentPage,
    ) {}

    /**
     * Hydrate a paginated collection from a JSON:API list response payload.
     *
     * Each `data[*]` resource object is passed to `$itemFactory` to produce a
     * typed DTO. Pagination links and meta are read defensively — if absent
     * they resolve to null so this works for unpaginated responses too.
     *
     * @param  array<string, mixed>  $payload  The full decoded response body.
     * @param  callable(array<string, mixed>): mixed  $itemFactory  Factory for each resource object.
     */
    public static function fromJsonApi(array $payload, callable $itemFactory): self
    {
        $items = array_map($itemFactory, (array) ($payload['data'] ?? []));

        /** @var array<string, string> $links */
        $links = $payload['links'] ?? [];

        /** @var array<string, mixed> $meta */
        $meta = $payload['meta'] ?? [];

        return new self(
            items: $items,
            nextUrl: isset($links['next']) ? (string) $links['next'] : null,
            prevUrl: isset($links['prev']) ? (string) $links['prev'] : null,
            firstUrl: isset($links['first']) ? (string) $links['first'] : null,
            lastUrl: isset($links['last']) ? (string) $links['last'] : null,
            total: isset($meta['total']) ? (int) $meta['total'] : null,
            perPage: isset($meta['per_page']) ? (int) $meta['per_page'] : null,
            currentPage: isset($meta['current_page']) ? (int) $meta['current_page'] : null,
        );
    }
}
