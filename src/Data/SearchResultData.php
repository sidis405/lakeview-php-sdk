<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use Spatie\LaravelData\Data;

/**
 * Flat DTO for a transcript search response.
 *
 * The `/api/v1/search` surface is a plain JSON envelope, not a JSON:API
 * document: it carries the matched `data` rows alongside a result `count`, the
 * `index_status` (the search index can be `available` or `unavailable`), and a
 * `request_id` for tracing. The optional `overage` string is only present when
 * the index is available. The matched rows are returned opaquely as arrays
 * because their shape is not pinned by the contract. Envelope knowledge lives
 * only in {@see fromResponse()}.
 */
class SearchResultData extends Data
{
    /**
     * @param  array<int, array<string, mixed>>  $items  The matched result rows from `data`.
     */
    public function __construct(
        public readonly array $items,
        public readonly int $count,
        public readonly string $indexStatus,
        public readonly string $requestId,
        public readonly ?string $overage,
    ) {}

    /**
     * Project the search response envelope into a flat DTO.
     *
     * @param  array<string, mixed>  $payload  The full decoded response body.
     */
    public static function fromResponse(array $payload): self
    {
        return new self(
            items: array_values((array) ($payload['data'] ?? [])),
            count: (int) ($payload['count'] ?? 0),
            indexStatus: (string) ($payload['index_status'] ?? ''),
            requestId: (string) ($payload['request_id'] ?? ''),
            overage: isset($payload['overage']) ? (string) $payload['overage'] : null,
        );
    }

    /**
     * Whether the search index was queryable for this request. When false the
     * `items` list is empty regardless of how many videos match.
     */
    public function isIndexAvailable(): bool
    {
        return $this->indexStatus === 'available';
    }
}
