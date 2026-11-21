<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use InvalidArgumentException;

/**
 * How to split a file for a multipart upload. The server picks the part size, so the SDK
 * never assumes one. On a resume, `$completedParts` holds the ETags of parts already
 * uploaded, so finalize can include them without uploading them again.
 */
final readonly class UploadPlan
{
    use SerializesToArray;

    /**
     * @param  list<array{part_number: int, url: string}>  $presignedUrls
     * @param  list<array{part_number: int, etag: string}>  $completedParts
     */
    public function __construct(
        public UploadSessionData $session,
        public int $partSize,
        public int $totalParts,
        public array $presignedUrls,
        public array $completedParts,
    ) {}

    /**
     * Throws when `data` is empty or `meta` lacks a positive part size and part count, as in
     * a dry-run response. A plan with zero-sized parts could never cover the file.
     *
     * @param  array<string, mixed>  $data
     * @param  array<string, mixed>  $meta
     */
    public static function fromResponse(array $data, array $meta): self
    {
        $wire = new WireAttributes($meta);

        if ($data === []) {
            throw new InvalidArgumentException('Upload create/resume response is missing the `data` object.');
        }

        $partSize = $wire->int('part_size');
        $totalParts = $wire->int('total_parts');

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
            $wire->array('presigned_urls'),
        );

        $completedParts = array_map(
            static fn (array $part): array => [
                'part_number' => (int) $part['part_number'],
                'etag' => (string) $part['etag'],
            ],
            $wire->array('completed_parts'),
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
