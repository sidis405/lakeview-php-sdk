<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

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
    /**
     * @return PaginatedCollection<WebhookEndpointData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function list(): PaginatedCollection
    {
        /** @var PaginatedCollection<WebhookEndpointData> */
        return $this->connector->send(new ListWebhookEndpointsRequest)->throw()->dto();
    }

    /**
     * @param  array{url: string, subscriptions: array<string>, status?: string}  $payload
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function create(array $payload): WebhookEndpointData
    {
        /** @var WebhookEndpointData */
        return $this->connector->send(new CreateWebhookEndpointRequest($payload))->throw()->dto();
    }

    /**
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function get(string $webhookEndpointId): WebhookEndpointData
    {
        /** @var WebhookEndpointData */
        return $this->connector->send(new GetWebhookEndpointRequest($webhookEndpointId))->throw()->dto();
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
        /** @var WebhookEndpointData */
        return $this->connector->send(new UpdateWebhookEndpointRequest($webhookEndpointId, $payload))->throw()->dto();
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
        /** @var WebhookSecretData */
        return $this->connector->send(new RotateWebhookEndpointSecretRequest($webhookEndpointId))->throw()->dto();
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
        /** @var PaginatedCollection<WebhookDeadLetterData> */
        return $this->connector->send(new ListWebhookDeadLettersRequest)->throw()->dto();
    }

    /**
     * Resends the original frozen envelope, not the resource's current state.
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function replayDeadLetter(string $deadLetterId): WebhookDeadLetterData
    {
        /** @var WebhookDeadLetterData */
        return $this->connector->send(new ReplayWebhookDeadLetterRequest($deadLetterId))->throw()->dto();
    }

    /**
     * @return PaginatedCollection<WebhookDeliveryAttemptData>
     *
     * @throws LakeviewRequestException When the server returns a 4xx or 5xx response.
     */
    public function deliveryAttempts(): PaginatedCollection
    {
        /** @var PaginatedCollection<WebhookDeliveryAttemptData> */
        return $this->connector->send(new ListWebhookDeliveryAttemptsRequest)->throw()->dto();
    }
}
