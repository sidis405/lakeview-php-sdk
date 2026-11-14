<?php

declare(strict_types=1);

namespace Lakeview\Sdk;

use Lakeview\Sdk\Http\GuzzleStorageGetSender;
use Lakeview\Sdk\Http\GuzzleStoragePutSender;
use Lakeview\Sdk\Http\StorageGetSender;
use Lakeview\Sdk\Http\StoragePutSender;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;
use Lakeview\Sdk\Resources\AccountResource;
use Lakeview\Sdk\Resources\ApiTokensResource;
use Lakeview\Sdk\Resources\AssetsResource;
use Lakeview\Sdk\Resources\AudioTracksResource;
use Lakeview\Sdk\Resources\ExportsResource;
use Lakeview\Sdk\Resources\ImportsResource;
use Lakeview\Sdk\Resources\LiveStreamsResource;
use Lakeview\Sdk\Resources\OperationsResource;
use Lakeview\Sdk\Resources\RenditionsResource;
use Lakeview\Sdk\Resources\SearchResource;
use Lakeview\Sdk\Resources\UploadsResource;
use Lakeview\Sdk\Resources\VideosResource;
use Lakeview\Sdk\Resources\WebhookEndpointsResource;
use Saloon\Http\Response;

class Lakeview
{
    public function __construct(
        protected string $baseUrl,
        protected ?string $token = null,
        protected ?int $tries = null,
        protected ?int $retryInterval = null,
        protected ?StoragePutSender $sender = null,
        protected ?StorageGetSender $getSender = null,
    ) {}

    public function connector(): LakeviewConnector
    {
        return new LakeviewConnector(
            baseUrl: $this->baseUrl,
            token: $this->token,
            tries: $this->tries,
            retryInterval: $this->retryInterval,
        );
    }

    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    public function videos(): VideosResource
    {
        return new VideosResource($this->connector());
    }

    public function uploads(): UploadsResource
    {
        return new UploadsResource(
            $this->connector(),
            $this->sender ?? new GuzzleStoragePutSender,
        );
    }

    public function operations(): OperationsResource
    {
        return new OperationsResource($this->connector());
    }

    public function exports(): ExportsResource
    {
        return new ExportsResource(
            $this->connector(),
            $this->getSender ?? new GuzzleStorageGetSender,
        );
    }

    public function liveStreams(): LiveStreamsResource
    {
        return new LiveStreamsResource($this->connector());
    }

    public function webhookEndpoints(): WebhookEndpointsResource
    {
        return new WebhookEndpointsResource($this->connector());
    }

    public function account(): AccountResource
    {
        return new AccountResource($this->connector());
    }

    public function apiTokens(): ApiTokensResource
    {
        return new ApiTokensResource($this->connector());
    }

    public function assets(): AssetsResource
    {
        return new AssetsResource($this->connector());
    }

    public function audioTracks(): AudioTracksResource
    {
        return new AudioTracksResource(
            $this->connector(),
            $this->sender ?? new GuzzleStoragePutSender,
        );
    }

    public function renditions(): RenditionsResource
    {
        return new RenditionsResource($this->connector());
    }

    public function imports(): ImportsResource
    {
        return new ImportsResource($this->connector());
    }

    public function search(): SearchResource
    {
        return new SearchResource($this->connector());
    }

    public function capabilities(): Response
    {
        return $this->connector()->send(new GetCapabilitiesRequest);
    }
}
