<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

class DuplicateContentData
{
    use SerializesToArray;

    /**
     * @param  array{id: string, title: string}|null  $video
     */
    public function __construct(
        public readonly string $id,
        public readonly bool $duplicate,
        public readonly ?array $video,
    ) {}

    /** @param  array<string, mixed>  $data */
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
