<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Search returns plain JSON, not JSON:API. Rows stay raw arrays because the
 * contract does not pin their shape.
 */
final readonly class SearchResultData
{
    use SerializesToArray;

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    public function __construct(
        public array $items,
        public int $count,
        public string $indexStatus,
        public string $requestId,
        public ?string $overage,
    ) {}

    /** @param  array<string, mixed>  $payload */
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
     * When false, `items` is empty however many videos would match.
     */
    public function isIndexAvailable(): bool
    {
        return $this->indexStatus === 'available';
    }
}
