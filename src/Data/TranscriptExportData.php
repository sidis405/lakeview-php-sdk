<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

final readonly class TranscriptExportData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $format,
        public string $filename,
        public string $content,
    ) {}

    /** @param array<string, mixed> $data */
    public static function fromJsonApi(array $data): self
    {
        $wire = WireAttributes::ofResource($data);

        return new self(
            id: $wire->id(),
            format: $wire->string('format'),
            filename: $wire->string('filename'),
            content: $wire->string('content'),
        );
    }
}
