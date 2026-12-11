<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Data;

use SensitiveParameter;

/**
 * A test account as it is made. The server sends the token and the claim link this once only,
 * so store them straight away. The account is deleted with its Videos at `expiresAt` unless a
 * person keeps it from the claim link first.
 */
final readonly class TestAccountData
{
    use SerializesToArray;

    public function __construct(
        public string $id,
        #[SensitiveParameter] public string $token,
        public string $expiresAt,
        #[SensitiveParameter] public string $claimUrl,
        public string $mcpUrl,
        #[SensitiveParameter] public string $claudeMcpAdd,
    ) {}

    /** @param  array<string, mixed>  $data */
    public static function fromJsonApi(array $data): self
    {
        $attrs = WireAttributes::ofResource($data);

        return new self(
            id: $attrs->id(),
            token: $attrs->string('token'),
            expiresAt: $attrs->string('expires_at'),
            claimUrl: $attrs->string('claim_url'),
            mcpUrl: $attrs->string('mcp_url'),
            claudeMcpAdd: $attrs->string('claude_mcp_add'),
        );
    }
}
