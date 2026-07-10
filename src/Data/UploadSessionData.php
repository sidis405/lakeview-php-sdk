<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Flat DTO for an Upload Session resource.
 *
 * Projects the JSON:API `upload-sessions` envelope (`data.type`,
 * `data.attributes`) onto flat properties. Consumers read `$session->partSize`,
 * never the raw envelope. The JSON:API knowledge lives only in
 * {@see fromJsonApi()}.
 */
class UploadSessionData
{
    use SerializesToArray;

    public function __construct(
        public readonly string $id,
        public readonly string $fileName,
        public readonly string $contentType,
        public readonly int $fileSize,
        public readonly int $partSize,
        public readonly int $totalParts,
        public readonly string $status,
        public readonly ?string $videoId,
        public readonly string $purpose,
        public readonly ?string $targetVideoId,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    /**
     * Flatten a JSON:API upload-session resource object into a flat DTO.
     *
     * Required fields (id, file_name, file_size, part_size, total_parts, status)
     * are dereferenced directly: a malformed response surfaces loudly rather
     * than projecting silent empty/zero defaults.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            id: (string) $data['id'],
            fileName: (string) $attrs['file_name'],
            contentType: (string) ($attrs['content_type'] ?? ''),
            fileSize: (int) $attrs['file_size'],
            partSize: (int) $attrs['part_size'],
            totalParts: (int) $attrs['total_parts'],
            status: (string) $attrs['status'],
            videoId: isset($attrs['video_id']) ? (string) $attrs['video_id'] : null,
            purpose: (string) ($attrs['purpose'] ?? ''),
            targetVideoId: isset($attrs['target_video_id']) ? (string) $attrs['target_video_id'] : null,
            createdAt: isset($attrs['created_at']) ? (string) $attrs['created_at'] : null,
            updatedAt: isset($attrs['updated_at']) ? (string) $attrs['updated_at'] : null,
        );
    }
}
