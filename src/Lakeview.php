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

/**
 * The connector factory resolved out of the Laravel container.
 *
 * It holds the configured base URL, token, and retry posture read from
 * `config/lakeview-sdk.php`, and hands out a {@see LakeviewConnector} wired with
 * them. The `Lakeview` facade proxies to this so consumers can call
 * `Lakeview::connector()` without touching configuration themselves.
 */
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

    /**
     * Build a connector wired with the configured base URL, token, and retry posture.
     */
    public function connector(): LakeviewConnector
    {
        return new LakeviewConnector(
            baseUrl: $this->baseUrl,
            token: $this->token,
            tries: $this->tries,
            retryInterval: $this->retryInterval,
        );
    }

    /**
     * The configured base URL, e.g. `https://withlakeview.com/api/v1`.
     */
    public function baseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * The Videos resource grouping.
     */
    public function videos(): VideosResource
    {
        return new VideosResource($this->connector());
    }

    /**
     * The Uploads resource grouping. The storage PUT sender is the one injected
     * at construction (the service provider passes the container-bound
     * {@see StoragePutSender}); a directly constructed factory falls back to the
     * default {@see GuzzleStoragePutSender}.
     */
    public function uploads(): UploadsResource
    {
        return new UploadsResource(
            $this->connector(),
            $this->sender ?? new GuzzleStoragePutSender,
        );
    }

    /**
     * The Operations resource grouping.
     */
    public function operations(): OperationsResource
    {
        return new OperationsResource($this->connector());
    }

    /**
     * The Exports resource grouping. The storage GET sender is the one injected
     * at construction (the service provider passes the container-bound
     * {@see StorageGetSender}); a directly constructed factory falls back to the
     * default {@see GuzzleStorageGetSender}.
     */
    public function exports(): ExportsResource
    {
        return new ExportsResource(
            $this->connector(),
            $this->getSender ?? new GuzzleStorageGetSender,
        );
    }

    /**
     * The Live Streams resource grouping.
     */
    public function liveStreams(): LiveStreamsResource
    {
        return new LiveStreamsResource($this->connector());
    }

    /**
     * The Webhook Endpoints resource grouping.
     */
    public function webhookEndpoints(): WebhookEndpointsResource
    {
        return new WebhookEndpointsResource($this->connector());
    }

    /**
     * The Account resource grouping.
     */
    public function account(): AccountResource
    {
        return new AccountResource($this->connector());
    }

    /**
     * The API Tokens resource grouping.
     */
    public function apiTokens(): ApiTokensResource
    {
        return new ApiTokensResource($this->connector());
    }

    /**
     * The Assets resource grouping.
     */
    public function assets(): AssetsResource
    {
        return new AssetsResource($this->connector());
    }

    /**
     * The Audio Tracks resource grouping. Its upload's part PUTs use the same
     * storage PUT sender as {@see uploads()}.
     */
    public function audioTracks(): AudioTracksResource
    {
        return new AudioTracksResource(
            $this->connector(),
            $this->sender ?? new GuzzleStoragePutSender,
        );
    }

    /**
     * The Renditions resource grouping.
     */
    public function renditions(): RenditionsResource
    {
        return new RenditionsResource($this->connector());
    }

    /**
     * The Imports resource grouping.
     */
    public function imports(): ImportsResource
    {
        return new ImportsResource($this->connector());
    }

    /**
     * The Search resource grouping.
     */
    public function search(): SearchResource
    {
        return new SearchResource($this->connector());
    }

    /**
     * Fetch the account-aware capability discovery document
     * (`GET /api/v1/capabilities`): what the caller can do and what it costs.
     *
     * Capabilities has no resource grouping, so this sends the request straight
     * through the connector and returns the raw Saloon {@see Response}.
     */
    public function capabilities(): Response
    {
        return $this->connector()->send(new GetCapabilitiesRequest);
    }
}
