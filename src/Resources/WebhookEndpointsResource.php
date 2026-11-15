<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Concerns\SendsTypedRequests;
use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Data\WebhookDeadLetterData;
use Lakeview\Sdk\Data\WebhookDeliveryAttemptData;
use Lakeview\Sdk\Data\WebhookEndpointData;
use Lakeview\Sdk\Data\WebhookSecretData;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Requests\WebhookEndpoints\CreateWebhookEndpointRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\DeleteWebhookEndpointRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\GetWebhookEndpointRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\ListWebhookDeadLettersRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\ListWebhookDeliveryAttemptsRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\ListWebhookEndpointsRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\ReplayWebhookDeadLetterRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\RotateWebhookEndpointSecretRequest;
use Lakeview\Sdk\Requests\WebhookEndpoints\UpdateWebhookEndpointRequest;
use Saloon\Http\BaseResource;

class WebhookEndpointsResource extends BaseResource
{
    use SendsTypedRequests;

    /**
     * @return PaginatedCollection<WebhookEndpointData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function list(): PaginatedCollection
    {
        return $this->sendForCollection(new ListWebhookEndpointsRequest, WebhookEndpointData::class);
    }

    /**
     * The returned endpoint carries the one-time `signingSecret`; store it now, because no
     * later read returns it.
     *
     * @param  array{url: string, subscriptions: array<string>, status?: string}  $payload
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function create(array $payload): WebhookEndpointData
    {
        return $this->sendFor(new CreateWebhookEndpointRequest($payload), WebhookEndpointData::class);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function get(string $webhookEndpointId): WebhookEndpointData
    {
        return $this->sendFor(new GetWebhookEndpointRequest($webhookEndpointId), WebhookEndpointData::class);
    }

    /**
     * Full replace: send the whole desired state, not a patch.
     *
     * @param  array{url: string, subscriptions: array<string>, status?: string}  $payload
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function update(string $webhookEndpointId, array $payload): WebhookEndpointData
    {
        return $this->sendFor(new UpdateWebhookEndpointRequest($webhookEndpointId, $payload), WebhookEndpointData::class);
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function delete(string $webhookEndpointId): void
    {
        $this->connector->send(new DeleteWebhookEndpointRequest($webhookEndpointId))->throw();
    }

    /**
     * The plaintext secret is only on this response and cannot be read again.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function rotateSecret(string $webhookEndpointId): WebhookSecretData
    {
        return $this->sendFor(new RotateWebhookEndpointSecretRequest($webhookEndpointId), WebhookSecretData::class);
    }

    /**
     * Dead letters are deliveries that exhausted every retry.
     *
     * @return PaginatedCollection<WebhookDeadLetterData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function deadLetters(): PaginatedCollection
    {
        return $this->sendForCollection(new ListWebhookDeadLettersRequest, WebhookDeadLetterData::class);
    }

    /**
     * Resends the original frozen envelope, not the resource's current state.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function replayDeadLetter(string $deadLetterId): WebhookDeadLetterData
    {
        return $this->sendFor(new ReplayWebhookDeadLetterRequest($deadLetterId), WebhookDeadLetterData::class);
    }

    /**
     * @return PaginatedCollection<WebhookDeliveryAttemptData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function deliveryAttempts(): PaginatedCollection
    {
        return $this->sendForCollection(new ListWebhookDeliveryAttemptsRequest, WebhookDeliveryAttemptData::class);
    }
}
