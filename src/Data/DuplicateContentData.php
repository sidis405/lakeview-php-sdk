<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * Flat DTO for the advisory duplicate-content check.
 */
class DuplicateContentData
{
    use SerializesToArray;

    /**
     * @param  array{id: string, title: string}|null  $video  Existing matching Video pointer on a duplicate hit.
     */
    public function __construct(
        public readonly string $id,
        public readonly bool $duplicate,
        public readonly ?array $video,
    ) {}

    /**
     * Flatten a JSON:API content-dedup-check resource object into a flat DTO.
     *
     * @param  array<string, mixed>  $data  The `data` object from the JSON:API envelope.
     */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        $video = null;
        if (is_array($attrs['video'] ?? null)) {
            $video = [
                'id' => (string) ($attrs['video']['id'] ?? ''),
                'title' => (string) ($attrs['video']['title'] ?? ''),
            ];
        }

        return new self(
            id: (string) ($data['id'] ?? ''),
            duplicate: (bool) ($attrs['duplicate'] ?? false),
            video: $video,
        );
    }
}
