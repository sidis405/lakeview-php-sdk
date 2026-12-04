<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Concerns;

use Lakeview\Sdk\Data\PublicLinkData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Exceptions\MissingFieldException;
use Lakeview\Sdk\Requests\Videos\DeletePublicLinkRequest;
use Lakeview\Sdk\Requests\Videos\GetPublicLinkRequest;
use Lakeview\Sdk\Requests\Videos\TurnOnPublicLinkRequest;

/** @internal */
trait ManagesPublicLink
{
    use SendsTypedRequests;

    /**
     * The Video's Public Link with its `url`. Unlike a watch link, it can be read
     * again at any time.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response, including 404 while the link is off.
     * @throws MissingFieldException When the response leaves out a field the API always sends.
     */
    public function publicLink(string $videoId): PublicLinkData
    {
        return $this->sendFor(new GetPublicLinkRequest($videoId));
    }

    /**
     * Lets anyone with the link watch this video without signing in, with no expiry
     * and no viewer watermark. Turning it on again returns the same link. A plan that
     * caps how long a link lasts gets a 422 on `expiry`.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     * @throws MissingFieldException When the response leaves out a field the API always sends. The request may have succeeded on the server.
     */
    public function turnOnPublicLink(string $videoId): PublicLinkData
    {
        return $this->sendFor(new TurnOnPublicLinkRequest($videoId));
    }

    /**
     * The link stops working at once; the Video's watch links keep working. Turning
     * it on again makes a new link. Turning it off twice is harmless.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function turnOffPublicLink(string $videoId): void
    {
        $this->sendForNoContent(new DeletePublicLinkRequest($videoId));
    }
}
