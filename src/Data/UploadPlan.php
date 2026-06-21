<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use InvalidArgumentException;
use Spatie\LaravelData\Data;

/**
 * The create/resume projection: everything the orchestrator needs to upload the
 * remaining parts of a multipart session.
 *
 * The server decides the part size (`meta.part_size`), so the SDK reads it from
 * here rather than hardcoding it. `$presignedUrls` carries the parts that still
 * need a PUT; `$completedParts` carries the parts the server already has stored
 * (their ETags, so a resume can finalize without re-uploading them). Both stay
 * as plain typed arrays — minting a value object per part is over-engineering.
 */
class UploadPlan extends Data
{
    /**
     * @param  list<array{part_number: int, url: string}>  $presignedUrls  Parts still needing a PUT.
     * @param  list<array{part_number: int, etag: string}>  $completedParts  Parts already stored server-side.
     */
    public function __construct(
        public readonly UploadSessionData $session,
        public readonly int $partSize,
        public readonly int $totalParts,
        public readonly array $presignedUrls,
        public readonly array $completedParts,
    ) {}

    /**
     * Build a plan from the create/resume response: the `data` envelope plus the
     * top-level `meta` carrying part_size, total_parts, and the protocol arrays.
     *
     * The `data` object must be present and `meta` must carry a positive
     * part_size and total_parts. A malformed or dry-run response (e.g. a 200 with
     * no body) throws rather than projecting a zero-value plan that would later
     * divide the file into impossible parts.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     * @param  array<string, mixed>  $meta  The top-level `meta` object.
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
