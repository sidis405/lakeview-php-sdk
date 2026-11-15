<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Search returns plain JSON, not JSON:API. Each row is a raw SearchMoment array; a typed
 * row class would add public API that the SDK must then keep stable.
 */
final readonly class SearchResultData
{
    use SerializesToArray;

    /**
     * @param  array<int, array<string, mixed>>  $items
     * @param  bool|null  $overage  Null when the index is unavailable, which omits the field.
     */
    public function __construct(
        public array $items,
        public int $count,
        public string $indexStatus,
        public string $requestId,
        public ?bool $overage,
    ) {}

    /** @param  array<string, mixed>  $payload */
    public static function fromResponse(array $payload): self
    {
        return new self(
            items: array_values((array) ($payload['data'] ?? [])),
            count: (int) ($payload['count'] ?? 0),
            indexStatus: (string) ($payload['index_status'] ?? ''),
            requestId: (string) ($payload['request_id'] ?? ''),
            overage: isset($payload['overage']) ? (bool) $payload['overage'] : null,
        );
    }

    /**
     * When false, `items` is empty however many videos would match.
     */
    public function isIndexAvailable(): bool
    {
        return $this->indexStatus === 'available';
    }
}
