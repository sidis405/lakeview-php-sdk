<?php

declare(strict_types=1);

namespace Lakeview\Sdk;

use Lakeview\Sdk\Http\GuzzleStorageGetSender;
use Lakeview\Sdk\Http\GuzzleStoragePutSender;
use Lakeview\Sdk\Http\StorageGetSender;
use Lakeview\Sdk\Http\StoragePutSender;
use Lakeview\Sdk\Resources\ExportsResource;
use Lakeview\Sdk\Resources\OperationsResource;
use Lakeview\Sdk\Resources\UploadsResource;
use Lakeview\Sdk\Resources\VideosResource;

/**
 * The connector factory resolved out of the Laravel container (Module J).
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
     * The Videos resource grouping. Entry point for all Video operations:
     * `Lakeview::videos()->get($id)`, `Lakeview::videos()->renditions($id)`.
     */
    public function videos(): VideosResource
    {
        return new VideosResource($this->connector());
    }

    /**
     * The Uploads resource grouping. Entry point for the direct-to-storage
     * multipart lifecycle: `Lakeview::uploads()->start($filePath)`. The storage
     * PUT sender is the one injected at construction (the service provider passes
     * the container-bound {@see StoragePutSender}); a directly constructed
     * factory falls back to the default {@see GuzzleStoragePutSender}.
     */
    public function uploads(): UploadsResource
    {
        return new UploadsResource(
            $this->connector(),
            $this->sender ?? new GuzzleStoragePutSender,
        );
    }

    /**
     * The Operations resource grouping. Entry point for polling long-running async
     * mutations: `Lakeview::operations()->wait($id)` blocks until the Operation is
     * terminal, or `Lakeview::operations()->get($id)` returns a handle to drive.
     */
    public function operations(): OperationsResource
    {
        return new OperationsResource($this->connector());
    }

    /**
     * The Exports resource grouping. Entry point for downloading video or library
     * exports: `Lakeview::exports()->video($id, $dir)` fetches the manifest and
     * streams objects locally; `Lakeview::exports()->library($dir)` drives the
     * async export Operation then downloads. The storage GET sender is the one
     * injected at construction (the service provider passes the container-bound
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
}
