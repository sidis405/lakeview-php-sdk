<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use InvalidArgumentException;
use Lakeview\Sdk\Data\AudioTrackData;
use Lakeview\Sdk\Data\UploadPlan;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Http\StoragePutSender;
use Lakeview\Sdk\Requests\AudioTracks\UpdateAudioTrackRequest;
use Lakeview\Sdk\Requests\Videos\CreateAudioTrackUploadRequest;
use Lakeview\Sdk\Requests\Videos\FinalizeAudioTrackUploadRequest;
use Lakeview\Sdk\Upload\MultipartUploader;
use Saloon\Http\BaseResource;
use Saloon\Http\Connector;

/**
 * The Audio Tracks resource grouping.
 *
 * Reached via `Lakeview::audioTracks()`. Adds a standalone audio file (a dub, a
 * cleaned mix) to an existing Video as a new audio track, and relabels a track.
 * The upload's part PUTs ride the injected {@see StoragePutSender}.
 */
class AudioTracksResource extends BaseResource
{
    private readonly MultipartUploader $uploader;

    public function __construct(Connector $connector, StoragePutSender $sender)
    {
        parent::__construct($connector);

        $this->uploader = new MultipartUploader($sender);
    }

    /**
     * Upload a local AAC, MP3 or WAV file as a new audio track of a Video:
     * create the session, upload every part, then finalize.
     *
     * Lakeview refuses the finalize when `$durationSeconds` is too far from the
     * Video's own duration, before any encode is spent on the wrong file.
     *
     * @throws LakeviewRequestException When any `/api/v1` call returns a 4xx or 5xx response.
     * @throws InvalidArgumentException When the file is missing or empty, or its extension is not aac, mp3 or wav.
     */
    public function upload(string $videoId, string $filePath, int $durationSeconds): AudioTrackData
    {
        /** @var UploadPlan $plan */
        $plan = $this->connector->send(new CreateAudioTrackUploadRequest($videoId, [
            'file_name' => basename($filePath),
            'file_size' => $this->fileSize($filePath),
            'content_type' => $this->contentType($filePath),
        ]))->throw()->dto();

        $outcome = $this->uploader->uploadParts($filePath, $plan);

        /** @var AudioTrackData */
        return $this->connector->send(new FinalizeAudioTrackUploadRequest($videoId, $plan->session->id, [
            'declared_duration_seconds' => $durationSeconds,
            'parts' => $outcome->parts,
        ]))->throw()->dto();
    }

    /**
     * Relabel an audio track. A key left out of `$attributes` is left as it is,
     * and a key set to `null` clears it.
     *
     * @param  array{label?: ?string, language?: ?string}  $attributes
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function update(string $audioTrackId, array $attributes): AudioTrackData
    {
        /** @var AudioTrackData */
        return $this->connector->send(new UpdateAudioTrackRequest($audioTrackId, $attributes))->throw()->dto();
    }

    private function fileSize(string $filePath): int
    {
        $fileSize = filesize($filePath);

        if ($fileSize === false || $fileSize === 0) {
            throw new InvalidArgumentException(
                "Cannot read '{$filePath}': the file is missing, unreadable, or empty."
            );
        }

        return $fileSize;
    }

    /**
     * The content types the audio-track encode accepts, by file extension.
     */
    private function contentType(string $filePath): string
    {
        $extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

        return match ($extension) {
            'aac' => 'audio/aac',
            'mp3' => 'audio/mpeg',
            'wav' => 'audio/wav',
            default => throw new InvalidArgumentException(
                "Cannot upload '{$extension}' as an audio track: Lakeview accepts aac, mp3 and wav."
            ),
        };
    }
}
