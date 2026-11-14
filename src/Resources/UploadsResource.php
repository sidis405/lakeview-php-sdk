<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Closure;
use InvalidArgumentException;
use Lakeview\Sdk\Data\CostEnvelopeData;
use Lakeview\Sdk\Data\DuplicateContentData;
use Lakeview\Sdk\Data\UploadPlan;
use Lakeview\Sdk\Data\UploadProgress;
use Lakeview\Sdk\Data\UploadResult;
use Lakeview\Sdk\Data\UploadSessionData;
use Lakeview\Sdk\Data\VideoData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Http\StoragePutSender;
use Lakeview\Sdk\Requests\Uploads\CancelUploadSessionRequest;
use Lakeview\Sdk\Requests\Uploads\CheckDuplicateUploadRequest;
use Lakeview\Sdk\Requests\Uploads\CreateUploadSessionRequest;
use Lakeview\Sdk\Requests\Uploads\FinalizeUploadSessionRequest;
use Lakeview\Sdk\Requests\Uploads\GetUploadSessionRequest;
use Lakeview\Sdk\Requests\Uploads\PreviewUploadSessionRequest;
use Lakeview\Sdk\Requests\Uploads\ResumeUploadSessionRequest;
use Lakeview\Sdk\Upload\MultipartUploader;
use Saloon\Http\BaseResource;
use Saloon\Http\Connector;

class UploadsResource extends BaseResource
{
    private readonly MultipartUploader $uploader;

    public function __construct(
        Connector $connector,
        StoragePutSender $sender,
        ?MultipartUploader $uploader = null,
    ) {
        parent::__construct($connector);

        $this->uploader = $uploader ?? new MultipartUploader($sender);
    }

    /**
     * A paused run returns `paused === true` and no Video; continue it with {@see resume()}.
     *
     * @param  Closure|null  $onProgress  Called with an {@see UploadProgress} after each part; return false to pause.
     * @param  array<string, mixed>  $sourceMetadata  Probe hints merged into the finalize `source_metadata`.
     *
     * @throws LakeviewRequestException When any `/api/v1` call returns a 4xx or 5xx response.
     * @throws InvalidArgumentException When the file is missing, empty, or its content type cannot be
     *                                  derived and no `$contentType` override was given.
     */
    public function start(
        string $filePath,
        ?Closure $onProgress = null,
        array $sourceMetadata = [],
        ?int $folderId = null,
        ?string $contentType = null,
    ): UploadResult {
        /** @var UploadPlan $plan */
        $plan = $this->connector->send(
            new CreateUploadSessionRequest($this->createPayloadFor($filePath, $contentType))
        )->throw()->dto();

        return $this->runPlan($plan, $filePath, $onProgress, $sourceMetadata, $folderId);
    }

    /**
     * Dry-run of the create: checks quota and estimates cost, creating nothing.
     * The cost shape matches what `start()` and a quota denial return.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws InvalidArgumentException When the file is missing, empty, or its content type
     *                                  cannot be derived and no `$contentType` override was given.
     */
    public function preview(string $filePath, ?string $contentType = null): CostEnvelopeData
    {
        /** @var CostEnvelopeData */
        return $this->connector->send(
            new PreviewUploadSessionRequest($this->createPayloadFor($filePath, $contentType))
        )->throw()->dto();
    }

    /**
     * Uploads only the parts the server is still missing.
     *
     * @param  Closure|null  $onProgress  Called with an {@see UploadProgress} after each part; return false to pause.
     * @param  array<string, mixed>  $sourceMetadata  Probe hints merged into the finalize `source_metadata`.
     *
     * @throws LakeviewRequestException When any `/api/v1` call returns a 4xx or 5xx response.
     */
    public function resume(
        string $uploadSessionId,
        string $filePath,
        ?Closure $onProgress = null,
        array $sourceMetadata = [],
        ?int $folderId = null,
    ): UploadResult {
        /** @var UploadPlan $plan */
        $plan = $this->connector->send(new ResumeUploadSessionRequest($uploadSessionId))->throw()->dto();

        return $this->runPlan($plan, $filePath, $onProgress, $sourceMetadata, $folderId);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function cancel(string $uploadSessionId): UploadSessionData
    {
        /** @var UploadSessionData */
        return $this->connector->send(new CancelUploadSessionRequest($uploadSessionId))->throw()->dto();
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function get(string $uploadSessionId): UploadSessionData
    {
        /** @var UploadSessionData */
        return $this->connector->send(new GetUploadSessionRequest($uploadSessionId))->throw()->dto();
    }

    /**
     * `$contentHash` is a SHA-256 as 64 lowercase hex characters. The answer is
     * advisory and never blocks an upload.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function checkDuplicate(string $contentHash): DuplicateContentData
    {
        /** @var DuplicateContentData */
        return $this->connector->send(new CheckDuplicateUploadRequest($contentHash))->throw()->dto();
    }

    /** @param  array<string, mixed>  $sourceMetadata */
    private function runPlan(
        UploadPlan $plan,
        string $filePath,
        ?Closure $onProgress,
        array $sourceMetadata,
        ?int $folderId,
    ): UploadResult {
        $outcome = $this->uploader->uploadParts($filePath, $plan, $onProgress, $plan->completedParts);

        if ($outcome->paused) {
            return new UploadResult(session: $plan->session, video: null, paused: true);
        }

        $video = $this->finalize($plan->session->id, $outcome->parts, $sourceMetadata, $folderId);

        return new UploadResult(session: $plan->session, video: $video, paused: false);
    }

    /**
     * @param  list<array{part_number: int, etag: string}>  $parts
     * @param  array<string, mixed>  $sourceMetadata
     */
    private function finalize(string $uploadSessionId, array $parts, array $sourceMetadata, ?int $folderId): VideoData
    {
        $payload = [
            'parts' => $parts,
            'source_metadata' => array_merge([
                'duration_seconds' => null,
                'resolution_width' => null,
                'resolution_height' => null,
            ], $sourceMetadata),
        ];

        if ($folderId !== null) {
            $payload['folder_id'] = $folderId;
        }

        /** @var VideoData */
        return $this->connector->send(new FinalizeUploadSessionRequest($uploadSessionId, $payload))->throw()->dto();
    }

    /**
     * Shared by `start()` and `preview()` so both price the same payload.
     *
     * @return array{file_name: string, file_size: int, content_type: string}
     */
    private function createPayloadFor(string $filePath, ?string $contentType): array
    {
        return [
            'file_name' => basename($filePath),
            'file_size' => MultipartUploader::fileSize($filePath),
            'content_type' => $contentType ?? $this->guessContentType($filePath),
        ];
    }

    /**
     * Covers only the content types the create endpoint accepts.
     */
    private function guessContentType(string $filePath): string
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        return match ($extension) {
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            'mov', 'qt' => 'video/quicktime',
            'mkv' => 'video/x-matroska',
            default => throw new InvalidArgumentException(
                "Cannot determine content type for file extension '{$extension}'. Pass an explicit \$contentType to uploads()->start()."
            ),
        };
    }
}
