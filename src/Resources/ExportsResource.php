<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Closure;
use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Exceptions\OperationTimedOutException;
use Lakeview\Sdk\Exceptions\UnexpectedOperationStatusException;
use Lakeview\Sdk\Export\ExportDownloader;
use Lakeview\Sdk\Export\ExportDownloadOutcome;
use Lakeview\Sdk\Export\ExportDownloadProgress;
use Lakeview\Sdk\Export\ExportPollResult;
use Lakeview\Sdk\Http\StorageGetSender;
use Lakeview\Sdk\Requests\Exports\CreateExportRequest;
use Lakeview\Sdk\Requests\Exports\ExportVideoRequest;
use Lakeview\Sdk\Requests\Exports\GetExportRequest;
use Lakeview\Sdk\Retry\RealSleeper;
use Lakeview\Sdk\Retry\Sleeper;
use RuntimeException;
use Saloon\Http\BaseResource;
use Saloon\Http\Connector;

/**
 * The Exports resource grouping.
 *
 * Reached via `Lakeview::exports()`. Drives the full export lifecycle: fetch a
 * single-video manifest and reassemble objects locally; or kick off a
 * whole-library async export, poll until complete, and then download.
 *
 * `/api/v1` operations go through the Saloon connector. Object GETs ride the
 * injected {@see StorageGetSender}. The {@see ExportDownloader} owns iteration,
 * streaming, progress, pause, and retry (including re-fetch on expiry).
 *
 * **Re-fetch on expiry.** When a presigned URL returns 403 mid-download, the
 * downloader invokes the `$refetch` closure this resource provides. For
 * `video()`, the refetch re-calls `GET /videos/{id}/export` (a fresh
 * synchronous manifest). For `library()`, the refetch re-polls
 * `GET /exports/{id}` (the same export Operation poll that carries re-signed
 * `meta.manifest` on every successful response).
 *
 * **Poll loop reuse.** The library poll endpoint is `/exports/{id}`, NOT
 * `/operations/{id}`, because only `/exports/{id}` carries `meta.manifest`.
 * The generic {@see Operation} handle cannot be reused here — it polls
 * `/operations/{id}` and discards the manifest. Instead this resource reuses
 * Module G's *components*: {@see OperationData} (its `fromJsonApi`,
 * `isTerminal`/`isTransient`/`isSuccessful`/`pollAfterSeconds`), the
 * {@see Sleeper} seam for pacing, and the Module G exceptions
 * ({@see OperationFailedException}, {@see OperationTimedOutException},
 * {@see UnexpectedOperationStatusException}). The poll loop mirrors
 * `Operation::wait()` semantics exactly — same clamp, same default, same
 * terminal/transient/unknown branching — but sends {@see GetExportRequest}
 * and returns the terminal manifest.
 */
class ExportsResource extends BaseResource
{
    /**
     * The longest server-requested poll delay honored before the next poll.
     * Mirrors {@see Operation::MAX_POLL_AFTER_SECONDS}.
     */
    private const MAX_POLL_AFTER_SECONDS = 300;

    /**
     * Fallback poll wait when the server supplies no `poll_after_seconds`.
     */
    private const DEFAULT_POLL_AFTER_SECONDS = 2;

    private readonly ExportDownloader $downloader;

    private readonly Sleeper $sleeper;

    public function __construct(
        Connector $connector,
        StorageGetSender $getSender,
        ?ExportDownloader $downloader = null,
        ?Sleeper $sleeper = null,
    ) {
        parent::__construct($connector);

        $this->downloader = $downloader ?? new ExportDownloader($getSender);
        $this->sleeper = $sleeper ?? new RealSleeper;
    }

    /**
     * Fetch and return the export manifest for a single video without downloading.
     *
     * Useful for inspecting what would be exported, or as a building block for
     * callers that want to drive their own download loop.
     *
     * Throws `\LogicException` if the server returns a 4xx or 5xx response.
     *
     * @param  list<string>  $tiers  Tier filters (empty = all tiers).
     */
    public function manifestForVideo(string $videoId, array $tiers = []): ExportManifestData
    {
        /** @var ExportManifestData */
        return $this->connector->send(new ExportVideoRequest($videoId, $tiers))->dtoOrFail();
    }

    /**
     * Export a single video and download its objects into `$destinationDir`.
     *
     * Fetches the manifest once, then streams each object to
     * `$destinationDir/$object->key`, preserving the storage key hierarchy.
     * When a presigned URL expires mid-download, the manifest endpoint is
     * re-called to get freshly signed URLs before retrying.
     *
     * Throws `\LogicException` if any `/api/v1` call returns a 4xx or 5xx.
     *
     * @param  list<string>  $tiers  Tier filters (empty = all tiers).
     * @param  Closure(ExportDownloadProgress): bool|void|null  $onProgress  Called after each object; return false to pause.
     */
    public function video(
        string $videoId,
        string $destinationDir,
        array $tiers = [],
        ?Closure $onProgress = null,
    ): ExportDownloadOutcome {
        $manifest = $this->manifestForVideo($videoId, $tiers);

        $refetch = function () use ($videoId, $tiers): ExportManifestData {
            return $this->manifestForVideo($videoId, $tiers);
        };

        return $this->downloader->download($manifest, $destinationDir, $refetch, $onProgress);
    }

    /**
     * Export the whole account library and download all objects into `$destinationDir`.
     *
     * Posts to `POST /exports` to queue the export Operation, then polls
     * `GET /exports/{id}` until the Operation succeeds and `meta.manifest` is
     * populated. After terminal success, streams each object to
     * `$destinationDir/$object->key`. When a presigned URL expires mid-download,
     * the export is re-polled for a fresh manifest rather than fetching a
     * separate endpoint.
     *
     * Throws `\LogicException` if any `/api/v1` call returns a 4xx or 5xx.
     * Throws {@see OperationFailedException} when the export ends `failed` or `cancelled`.
     * Throws {@see OperationTimedOutException} when the Operation does not resolve within `$maxPolls`.
     *
     * @param  list<string>  $tiers  Tier filters (empty = all tiers).
     * @param  Closure(ExportDownloadProgress): bool|void|null  $onProgress  Called after each object; return false to pause.
     * @param  int  $maxPolls  Safety bound on the number of polls before giving up on a stuck server.
     */
    public function library(
        string $destinationDir,
        array $tiers = [],
        ?Closure $onProgress = null,
        int $maxPolls = 600,
    ): ExportDownloadOutcome {
        /** @var OperationData $initial */
        $initial = $this->connector->send(new CreateExportRequest($tiers))->dtoOrFail();

        $exportId = $initial->id;

        $manifest = $this->waitForExport($exportId, $maxPolls);

        $refetch = function () use ($exportId): ExportManifestData {
            /** @var ExportPollResult $result */
            $result = $this->connector->send(new GetExportRequest($exportId))->dtoOrFail();

            if ($result->manifest === null) {
                throw new RuntimeException(
                    "Re-poll of export {$exportId} returned no manifest; the export may have been revoked."
                );
            }

            return $result->manifest;
        };

        return $this->downloader->download($manifest, $destinationDir, $refetch, $onProgress);
    }

    /**
     * Poll `GET /exports/{id}` until the export Operation reaches a terminal
     * status, then return the terminal manifest.
     *
     * Mirrors `Operation::wait()` semantics: polls immediately, sleeps the
     * server's `poll_after_seconds` hint (clamped and defaulted), throws on
     * failure or unknown status, and gives up after `$maxPolls`.
     *
     * Does NOT use the generic {@see Operation} handle because only
     * `/exports/{id}` carries `meta.manifest` — polling `/operations/{id}`
     * would discard it.
     *
     * @throws OperationFailedException When the export ends `failed` or `cancelled`.
     * @throws UnexpectedOperationStatusException When a poll reports an unrecognised status.
     * @throws OperationTimedOutException When the export does not succeed within `$maxPolls`.
     * @throws RuntimeException When the export succeeds but `meta.manifest` is null.
     */
    private function waitForExport(string $exportId, int $maxPolls): ExportManifestData
    {
        $latestOperation = null;

        for ($poll = 0; $poll < $maxPolls; $poll++) {
            /** @var ExportPollResult $pollResult */
            $pollResult = $this->connector->send(new GetExportRequest($exportId))->dtoOrFail();

            $latestOperation = $pollResult->operation;

            if ($latestOperation->isTerminal()) {
                if (! $latestOperation->isSuccessful()) {
                    throw OperationFailedException::fromOperation($latestOperation);
                }

                if ($pollResult->manifest === null) {
                    throw new RuntimeException(
                        "Export {$exportId} succeeded but meta.manifest is null."
                    );
                }

                return $pollResult->manifest;
            }

            if (! $latestOperation->isTransient()) {
                throw UnexpectedOperationStatusException::fromOperation($latestOperation);
            }

            // Skip the wait after the final poll: the loop is about to give up,
            // so a trailing sleep buys nothing.
            if ($poll < $maxPolls - 1) {
                $this->sleeper->sleep($this->pollWaitFor($latestOperation));
            }
        }

        throw new OperationTimedOutException(
            $exportId,
            $latestOperation?->status ?? '',
            $maxPolls,
        );
    }

    /**
     * The number of whole seconds to wait before the next poll. Mirrors
     * `Operation::pollWaitFor()`: honors the server hint (clamped), falling
     * back to the default for a missing or non-positive value.
     */
    private function pollWaitFor(OperationData $operation): int
    {
        $hint = $operation->pollAfterSeconds;

        $wait = ($hint !== null && $hint > 0) ? $hint : self::DEFAULT_POLL_AFTER_SECONDS;

        return min($wait, self::MAX_POLL_AFTER_SECONDS);
    }
}
