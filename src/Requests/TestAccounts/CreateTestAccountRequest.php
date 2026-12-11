<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\TestAccounts;

use Lakeview\Sdk\Concerns\HasIdempotencyKey;
use Lakeview\Sdk\Concerns\HydratesData;
use Lakeview\Sdk\Data\TestAccountData;
use Lakeview\Sdk\Http\ProducesDto;
use Override;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/** @implements ProducesDto<TestAccountData> */
final class CreateTestAccountRequest extends Request implements ProducesDto
{
    use HasIdempotencyKey;
    use HydratesData;

    /**
     * Sent once, never retried. The server keys no idempotency on a call without a token, so a
     * retry after a lost answer makes a second account; and a refusal (a cap reached, test
     * accounts switched off) stays a refusal for hours, too long to wait for.
     */
    #[Override]
    public ?int $tries = 1;

    #[Override]
    protected Method $method = Method::POST;

    public function resolveEndpoint(): string
    {
        return '/test-accounts';
    }

    public function createDtoFromResponse(Response $response): TestAccountData
    {
        return $this->oneFrom($response, TestAccountData::fromJsonApi(...));
    }
}
