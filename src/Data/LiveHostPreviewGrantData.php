<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

/**
 * A grant for the stream owner's own preview, `id` being the live stream's id. Hand `grant` to
 * the host's browser page, which POSTs `{"token": grant}` to `passUrl` and gets a live pass
 * back. The preview takes no realtime seat and is never counted.
 *
 * The grant works once and only until `exp` (Unix seconds, 120 seconds after it is made), and
 * only from a browser page on one of the stream's allowed sites. Get a new grant for each swap.
 */
final readonly class LiveHostPreviewGrantData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        public string $grant,
        public int $exp,
        public string $passUrl,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        /** @var array<string, mixed> $attrs */
        $attrs = $data['attributes'] ?? [];

        return new self(
            id: (string) ($data['id'] ?? ''),
            grant: (string) ($attrs['grant'] ?? ''),
            exp: (int) ($attrs['exp'] ?? 0),
            passUrl: (string) ($attrs['pass_url'] ?? ''),
        );
    }
}
