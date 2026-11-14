<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use InvalidArgumentException;

/**
 * The server decides the part size, so the SDK never hardcodes it.
 * `$completedParts` carries ETags so a resume can finalize without re-uploading.
 */
class UploadPlan
{
    use SerializesToArray;

    /**
     * @param  list<array{part_number: int, url: string}>  $presignedUrls
     * @param  list<array{part_number: int, etag: string}>  $completedParts
     */
    public function __construct(
        public readonly UploadSessionData $session,
        public readonly int $partSize,
        public readonly int $totalParts,
        public readonly array $presignedUrls,
        public readonly array $completedParts,
    ) {}

    /**
     * A malformed or dry-run response throws, because a zero-value plan would
     * split the file into impossible parts.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $meta
     */
    public static function fromResponse(array $data, array $meta): self
    {
        if ($data === []) {
            throw new InvalidArgumentException('Upload create/resume response is missing the `data` object.');
        }

        $partSize = (int) ($meta['part_size'] ?? 0);
        $totalParts = (int) ($meta['total_parts'] ?? 0);

        if ($partSize <= 0 || $totalParts <= 0) {
            throw new InvalidArgumentException(
                'Upload create/resume response `meta` is missing a positive part_size/total_parts; cannot plan the upload.'
            );
        }

        $session = UploadSessionData::fromJsonApi($data);

        $presignedUrls = array_map(
            static fn (array $part): array => [
                'part_number' => (int) $part['part_number'],
                'url' => (string) $part['url'],
            ],
            (array) ($meta['presigned_urls'] ?? []),
        );

        $completedParts = array_map(
            static fn (array $part): array => [
                'part_number' => (int) $part['part_number'],
                'etag' => (string) $part['etag'],
            ],
            (array) ($meta['completed_parts'] ?? []),
        );

        return new self(
            session: $session,
            partSize: $partSize,
            totalParts: $totalParts,
            presignedUrls: array_values($presignedUrls),
            completedParts: array_values($completedParts),
        );
    }
}
