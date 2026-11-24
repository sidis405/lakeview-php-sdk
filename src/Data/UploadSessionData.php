<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class UploadSessionData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $fileName,
        public string $contentType,
        public int $fileSize,
        public int $partSize,
        public int $totalParts,
        public string $status,
        public ?string $videoId,
        public string $purpose,
        public ?string $targetVideoId,
        public ?string $createdAt,
        public ?string $updatedAt,
        public int $teamId,
        public ?CreatedByData $createdBy,
    ) {}

    /**
     * Required fields have no defaults, so a missing field raises a PHP warning instead of
     * quietly becoming zero.
     *
     * @param  array<string, mixed>  $data
     */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            fileName: $attrs->requiredString('file_name'),
            contentType: $attrs->string('content_type'),
            fileSize: $attrs->requiredInt('file_size'),
            partSize: $attrs->requiredInt('part_size'),
            totalParts: $attrs->requiredInt('total_parts'),
            status: $attrs->requiredString('status'),
            videoId: $attrs->nullableString('video_id'),
            purpose: $attrs->string('purpose'),
            targetVideoId: $attrs->nullableString('target_video_id'),
            createdAt: $attrs->nullableString('created_at'),
            updatedAt: $attrs->nullableString('updated_at'),
            teamId: $attrs->requiredInt('team_id'),
            createdBy: $attrs->nullableInto('created_by', CreatedByData::fromArray(...)),
        );
    }
}
