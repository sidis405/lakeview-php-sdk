<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Closure;
use InvalidArgumentException;
use Lakeview\Sdk\Concerns\PacesOperationPolls;
use Lakeview\Sdk\Concerns\PausesWithJitter;
use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\ExportManifestData;
use Lakeview\Sdk\Data\OperationData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\OperationFailedException;
use Lakeview\Sdk\Exceptions\OperationTimedOutException;
use Lakeview\Sdk\Exceptions\UnexpectedOperationStatusException;
use Lakeview\Sdk\Export\ExportDownloader;
use Lakeview\Sdk\Export\ExportDownloadOutcome;
use Lakeview\Sdk\Export\ExportDownloadProgress;
use Lakeview\Sdk\Operations\Operation;
use Lakeview\Sdk\Requests\Exports\CreateExportRequest;
use Lakeview\Sdk\Requests\Exports\ExportVideoRequest;
use Lakeview\Sdk\Requests\Exports\GetExportRequest;
use RuntimeException;
use Saloon\Http\BaseResource;
use Saloon\Http\Connector;

/**
 * Presigned download URLs expire. When one expires mid-download (a 403), the
 * downloader calls `$refetch` for freshly signed URLs: `video()` fetches the
 * manifest again, and `library()` polls `/exports/{id}` again.
 *
 * `library()` polls `/exports/{id}` instead of using the {@see Operation} handle,
 * because only that route returns `meta.manifest`; `/operations/{id}` leaves it out.
 * Both use the same poll loop, in {@see PacesOperationPolls}.
 */
class ExportsResource extends BaseResource
{
    use PacesOperationPolls;
    use PausesWithJitter;
    use SendsTypedRequests;

    private readonly ExportDownloader $downloader;

    public function __construct(Connector $connector)
    {
        parent::__construct($connector);

        $this->downloader = new ExportDownloader;
    }

    /**
     * @param  list<string>  $tiers  Adds `renditions` or `assets` to the Source and uploaded Assets; empty adds neither.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function manifestForVideo(string $videoId, array $tiers = []): ExportManifestData
    {
        return $this->sendFor(new ExportVideoRequest($videoId, $tiers), ExportManifestData::class);
    }

    /**
     * Each object lands at `$destinationDir/$object->key`.
     *
     * @param  list<string>  $tiers  Adds `renditions` or `assets` to the Source and uploaded Assets; empty adds neither.
     * @param  (Closure(ExportDownloadProgress): mixed)|null  $onProgress  Called after each object; return false to pause.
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

        $refetch = (fn (): ExportManifestData => $this->manifestForVideo($videoId, $tiers));

        return $this->downloader->download($manifest, $destinationDir, $refetch, $onProgress);
    }

    /**
     * Blocks until the export Operation succeeds. Each object lands at `$destinationDir/$object->key`.
     *
     * @param  list<string>  $tiers  Adds `renditions` or `assets` to the Source and uploaded Assets; empty adds neither.
     * @param  (Closure(ExportDownloadProgress): mixed)|null  $onProgress  Called after each object; return false to pause.
     * @param  int  $maxPolls  How many polls to make before giving up on a server that never finishes.
     *
     * @throws InvalidArgumentException When `$maxPolls` is less than one.
     * @throws LakeviewRequestException When any `/api/v1` call returns a 4xx or 5xx response.
     * @throws OperationFailedException When the export ends `failed` or `cancelled`.
     * @throws OperationTimedOutException When the Operation does not resolve within `$maxPolls`.
     */
    public function library(
        string $destinationDir,
        array $tiers = [],
        ?Closure $onProgress = null,
        int $maxPolls = self::DEFAULT_MAX_POLLS,
    ): ExportDownloadOutcome {
        $this->assertCanPoll(__FUNCTION__, $maxPolls);

        $initial = $this->sendFor(new CreateExportRequest($tiers), OperationData::class);

        $exportId = $initial->id;

        $manifest = $this->waitForExport($exportId, $maxPolls);

        $refetch = (fn (): ExportManifestData => $this->waitForExport($exportId, $maxPolls));

        return $this->downloader->download($manifest, $destinationDir, $refetch, $onProgress);
    }

    /**
     * @throws OperationFailedException When the export ends `failed` or `cancelled`.
     * @throws UnexpectedOperationStatusException When a poll reports a status other than queued, running, succeeded, failed or cancelled.
     * @throws OperationTimedOutException When the export does not succeed within `$maxPolls`.
     * @throws RuntimeException When the export succeeds but `meta.manifest` is null.
     */
    private function waitForExport(string $exportId, int $maxPolls): ExportManifestData
    {
        $lastResponse = null;

        // Only `/exports/{id}` returns meta.manifest, so keep the last response and read the manifest from it.
        $this->pollUntilSucceeded($exportId, $maxPolls, function () use ($exportId, &$lastResponse): OperationData {
            $lastResponse = $this->connector->send(new GetExportRequest($exportId))->throw();

            return $this->dtoFrom($lastResponse, OperationData::class);
        });

        $manifest = $lastResponse?->json('meta.manifest');

        if (! is_array($manifest)) {
            throw new RuntimeException(
                "Export {$exportId} succeeded but meta.manifest is null."
            );
        }

        return ExportManifestData::fromArray($manifest);
    }
}
