<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\StorageStatsData;
use Lakeview\Sdk\Data\TeamEmbedOriginsData;
use Lakeview\Sdk\Data\TeamOverageBudgetData;
use Lakeview\Sdk\Data\UsageStatsData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Requests\Team\AddTeamEmbedOriginRequest;
use Lakeview\Sdk\Requests\Team\GetTeamEmbedOriginsRequest;
use Lakeview\Sdk\Requests\Team\GetTeamOverageBudgetRequest;
use Lakeview\Sdk\Requests\Team\GetTeamStorageRequest;
use Lakeview\Sdk\Requests\Team\GetTeamUsageRequest;
use Lakeview\Sdk\Requests\Team\RemoveTeamEmbedOriginRequest;
use Lakeview\Sdk\Requests\Team\UpdateTeamOverageBudgetRequest;
use Saloon\Http\BaseResource;

class TeamResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function storage(): StorageStatsData
    {
        return $this->sendFor(new GetTeamStorageRequest);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function usage(): UsageStatsData
    {
        return $this->sendFor(new GetTeamUsageRequest);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function overageBudget(): TeamOverageBudgetData
    {
        return $this->sendFor(new GetTeamOverageBudgetRequest);
    }

    /**
     * The budget is in whole cents, so 25_000 is 250.00; `null` removes it.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function updateOverageBudgetCents(?int $budgetCents): TeamOverageBudgetData
    {
        return $this->sendFor(
            new UpdateTeamOverageBudgetRequest(['budget_cents' => $budgetCents]));
    }

    /**
     * The team-wide origins allowed to embed your Videos, newest first. A Video
     * with its own origin list uses that list instead.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function embedOrigins(): TeamEmbedOriginsData
    {
        return $this->sendFor(new GetTeamEmbedOriginsRequest);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function addEmbedOrigin(string $origin): TeamEmbedOriginsData
    {
        return $this->sendFor(new AddTeamEmbedOriginRequest($origin));
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function removeEmbedOrigin(string $origin): TeamEmbedOriginsData
    {
        return $this->sendFor(new RemoveTeamEmbedOriginRequest($origin));
    }
}
