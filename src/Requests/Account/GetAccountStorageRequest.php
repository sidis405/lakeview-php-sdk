<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Requests\Account;

use Lakeview\Sdk\Data\StorageStatsData;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * Fetch the account storage sync status: `GET /api/v1/account/storage`.
 *
 * Maps to operationId `v1.account.storage`. The JSON:API envelope is projected
 * into a flat {@see StorageStatsData} DTO, exposing the denormalized level, the
 * authoritative ledger sum, their drift, and whether they agree.
 */
class GetAccountStorageRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/account/storage';
    }

    public function createDtoFromResponse(Response $response): StorageStatsData
    {
        return StorageStatsData::fromJsonApi((array) $response->json('data'));
    }
}
