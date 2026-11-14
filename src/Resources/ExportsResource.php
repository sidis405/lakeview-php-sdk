<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Closure;
use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Exceptions\OperationTimedOutException;
use Lakeview\Sdk\Exceptions\UnexpectedOperationStatusException;
use Lakeview\Sdk\Export\ExportDownloader;
use Lakeview\Sdk\Export\ExportDownloadOutcome;
use Lakeview\Sdk\Export\ExportDownloadProgress;
use Lakeview\Sdk\Export\ExportPollResult;
use Lakeview\Sdk\Http\StorageGetSender;
use Lakeview\Sdk\Operations\Operation;
use Lakeview\Sdk\Requests\Exports\CreateExportRequest;
use Lakeview\Sdk\Requests\Exports\ExportVideoRequest;
use Lakeview\Sdk\Requests\Exports\GetExportRequest;
use Lakeview\Sdk\Retry\RealSleeper;
use Lakeview\Sdk\Retry\Sleeper;
use RuntimeException;
use Saloon\Http\BaseResource;
use Saloon\Http\Connector;

/**
 * When a presigned URL expires (403) mid-download, the downloader calls the
 * `$refetch` closure for re-signed URLs: `video()` refetches the manifest,
 * `library()` re-polls `/exports/{id}`.
 *
 * The library export has its own poll loop instead of the generic {@see Operation}
 * handle because only `/exports/{id}` carries `meta.manifest`; `/operations/{id}`
 * drops it. The loop otherwise follows `Operation::wait()` (same clamp and default).
 */
class ExportsResource extends BaseResource
{
    /**
     * Stops a misbehaving server forcing an unbounded sleep. Matches {@see Operation::MAX_POLL_AFTER_SECONDS}.
     */
    private const MAX_POLL_AFTER_SECONDS = 300;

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
     * @param  list<string>  $tiers  Empty means all tiers.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function manifestForVideo(string $videoId, array $tiers = []): ExportManifestData
    {
        /** @var ExportManifestData */
        return $this->connector->send(new ExportVideoRequest($videoId, $tiers))->throw()->dto();
    }

    /**
     * Each object lands at `$destinationDir/$object->key`.
     *
     * @param  list<string>  $tiers  Empty means all tiers.
     * @param  Closure(ExportDownloadProgress): bool|void|null  $onProgress  Called after each object; return false to pause.
     *
     * @throws LakeviewRequestException When any `/api/v1` call returns a 4xx or 5xx response.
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
     * Blocks until the export Operation succeeds. Each object lands at `$destinationDir/$object->key`.
     *
     * @param  list<string>  $tiers  Empty means all tiers.
     * @param  Closure(ExportDownloadProgress): bool|void|null  $onProgress  Called after each object; return false to pause.
     * @param  int  $maxPolls  Bounds the wait on a stuck server.
     *
     * @throws LakeviewRequestException When any `/api/v1` call returns a 4xx or 5xx response.
     * @throws OperationFailedException When the export ends `failed` or `cancelled`.
     * @throws OperationTimedOutException When the Operation does not resolve within `$maxPolls`.
     */
    public function library(
        string $destinationDir,
        array $tiers = [],
        ?Closure $onProgress = null,
        int $maxPolls = 600,
    ): ExportDownloadOutcome {
        /** @var OperationData $initial */
        $initial = $this->connector->send(new CreateExportRequest($tiers))->throw()->dto();

        $exportId = $initial->id;

        $manifest = $this->waitForExport($exportId, $maxPolls);

        $refetch = function () use ($exportId, $maxPolls): ExportManifestData {
            return $this->waitForExport($exportId, $maxPolls);
        };

        return $this->downloader->download($manifest, $destinationDir, $refetch, $onProgress);
    }

    /**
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
            $pollResult = $this->connector->send(new GetExportRequest($exportId))->throw()->dto();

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

            // A sleep after the final poll would only delay the timeout.
            if ($poll < $maxPolls - 1) {
                $this->sleeper->sleep($this->pollWaitFor($latestOperation) * 1000);
            }
        }

        throw new OperationTimedOutException(
            $exportId,
            $latestOperation?->status ?? '',
            $maxPolls,
        );
    }

    private function pollWaitFor(OperationData $operation): int
    {
        $hint = $operation->pollAfterSeconds;

        $wait = ($hint !== null && $hint > 0) ? $hint : self::DEFAULT_POLL_AFTER_SECONDS;

        return min($wait, self::MAX_POLL_AFTER_SECONDS);
    }
}
