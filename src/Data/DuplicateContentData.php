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
        $attrs = new WireAttributes((array) ($data['attributes'] ?? []));

        $video = null;
        if ($attrs->nullableArray('video') !== null) {
            $wireVideo = $attrs->object('video');
            $video = [
                'id' => $wireVideo->string('id'),
                'title' => $wireVideo->string('title'),
            ];
        }

        return new self(
            id: (string) ($data['id'] ?? ''),
            duplicate: $attrs->bool('duplicate'),
            video: $video,
        );
    }
}
