<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Resources;

use Lakeview\Sdk\Data\PaginatedCollection;
use Lakeview\Sdk\Data\WebhookDeadLetterData;
use Lakeview\Sdk\Data\WebhookDeliveryAttemptData;
use Lakeview\Sdk\Data\WebhookEndpointData;
use Lakeview\Sdk\Data\WebhookSecretData;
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

/**
 * The Webhook Endpoints resource grouping.
 *
 * Reached via `Lakeview::webhookEndpoints()`. Manages the tenant's outbound
 * webhook subscriptions and exposes the two account-level delivery diagnostics
 * (dead letters and delivery attempts), so callers never construct Request
 * objects directly.
 */
class WebhookEndpointsResource extends BaseResource
{
    /**
     * List the tenant's webhook endpoints.
     *
     * @return PaginatedCollection<WebhookEndpointData>
     *
     * @throws \LogicException When the server returns a 4xx or 5xx response.
     */
    public function list(): PaginatedCollection
    {
        /** @var PaginatedCollection<WebhookEndpointData> */
        return $this->connector->send(new ListWebhookEndpointsRequest)->dtoOrFail();
    }

    /**
     * Create a webhook endpoint from a delivery URL, subscription set, and
     * optional status.
     *
     * @param  array{url: string, subscriptions: array<string>, status?: string}  $payload
     *
     * @throws \LogicException When the server returns a 4xx or 5xx response.
     */
    public function create(array $payload): WebhookEndpointData
    {
        /** @var WebhookEndpointData */
        return $this->connector->send(new CreateWebhookEndpointRequest($payload))->dtoOrFail();
    }

    /**
     * Fetch a single webhook endpoint by its ID.
     *
     * @throws \LogicException When the server returns a 4xx or 5xx response.
     */
    public function get(string $webhookEndpointId): WebhookEndpointData
    {
        /** @var WebhookEndpointData */
        return $this->connector->send(new GetWebhookEndpointRequest($webhookEndpointId))->dtoOrFail();
    }

    /**
     * Replace a webhook endpoint with the full desired state.
     *
     * @param  array{url: string, subscriptions: array<string>, status?: string}  $payload
     *
     * @throws \LogicException When the server returns a 4xx or 5xx response.
     */
    public function update(string $webhookEndpointId, array $payload): WebhookEndpointData
    {
        /** @var WebhookEndpointData */
        return $this->connector->send(new UpdateWebhookEndpointRequest($webhookEndpointId, $payload))->dtoOrFail();
    }

    /**
     * Delete a webhook endpoint. The server replies `204 No Content`.
     *
     * @throws \LogicException When the server returns a 4xx or 5xx response.
     */
    public function delete(string $webhookEndpointId): void
    {
        $this->connector->send(new DeleteWebhookEndpointRequest($webhookEndpointId))->dtoOrFail();
    }

    /**
     * Rotate a webhook endpoint's signing secret, returning the one-time
     * plaintext secret that is never read back afterwards.
     *
     * @throws \LogicException When the server returns a 4xx or 5xx response.
     */
    public function rotateSecret(string $webhookEndpointId): WebhookSecretData
    {
        /** @var WebhookSecretData */
        return $this->connector->send(new RotateWebhookEndpointSecretRequest($webhookEndpointId))->dtoOrFail();
    }

    /**
     * List the tenant's webhook dead letters: deliveries that exhausted every
     * retry.
     *
     * @return PaginatedCollection<WebhookDeadLetterData>
     *
     * @throws \LogicException When the server returns a 4xx or 5xx response.
     */
    public function deadLetters(): PaginatedCollection
    {
        /** @var PaginatedCollection<WebhookDeadLetterData> */
        return $this->connector->send(new ListWebhookDeadLettersRequest)->dtoOrFail();
    }

    /**
     * Replay a dead-lettered delivery by re-enqueuing its frozen envelope.
     *
     * @throws \LogicException When the server returns a 4xx or 5xx response.
     */
    public function replayDeadLetter(string $deadLetterId): WebhookDeadLetterData
    {
        /** @var WebhookDeadLetterData */
        return $this->connector->send(new ReplayWebhookDeadLetterRequest($deadLetterId))->dtoOrFail();
    }

    /**
     * List the tenant's webhook delivery attempts.
     *
     * @return PaginatedCollection<WebhookDeliveryAttemptData>
     *
     * @throws \LogicException When the server returns a 4xx or 5xx response.
     */
    public function deliveryAttempts(): PaginatedCollection
    {
        /** @var PaginatedCollection<WebhookDeliveryAttemptData> */
        return $this->connector->send(new ListWebhookDeliveryAttemptsRequest)->dtoOrFail();
    }
}
