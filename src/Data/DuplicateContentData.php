<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class DuplicateContentData
{
    use SerializesToArray;

    /**
     * @param  array{id: string, title: string}|null  $video
     */
    public function __construct(
        public string $id,
        public bool $duplicate,
        public ?array $video,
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
