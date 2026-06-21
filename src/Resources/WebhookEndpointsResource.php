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
     * Throws a typed API exception if the server returns a 4xx or 5xx response.
     *
     * @return PaginatedCollection<WebhookEndpointData>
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
     * Throws a typed API exception if the server returns a 4xx or 5xx response.
     *
     * @param  array{url: string, subscriptions: array<string>, status?: string}  $payload
     */
    public function create(array $payload): WebhookEndpointData
    {
        /** @var WebhookEndpointData */
        return $this->connector->send(new CreateWebhookEndpointRequest($payload))->dtoOrFail();
    }

    /**
     * Fetch a single webhook endpoint by its ID.
     *
     * Throws a typed API exception if the server returns a 4xx or 5xx response.
     */
    public function get(string $webhookEndpointId): WebhookEndpointData
    {
        /** @var WebhookEndpointData */
        return $this->connector->send(new GetWebhookEndpointRequest($webhookEndpointId))->dtoOrFail();
    }

    /**
     * Replace a webhook endpoint with the full desired state.
     *
     * Throws a typed API exception if the server returns a 4xx or 5xx response.
     *
     * @param  array{url: string, subscriptions: array<string>, status?: string}  $payload
     */
    public function update(string $webhookEndpointId, array $payload): WebhookEndpointData
    {
        /** @var WebhookEndpointData */
        return $this->connector->send(new UpdateWebhookEndpointRequest($webhookEndpointId, $payload))->dtoOrFail();
    }

    /**
     * Delete a webhook endpoint. The server replies `204 No Content`; a failure
     * surfaces as a thrown typed API exception.
     */
    public function delete(string $webhookEndpointId): void
    {
        $this->connector->send(new DeleteWebhookEndpointRequest($webhookEndpointId))->throw();
    }

    /**
     * Rotate a webhook endpoint's signing secret, returning the one-time
     * plaintext secret that is never read back afterwards.
     *
     * Throws a typed API exception if the server returns a 4xx or 5xx response.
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
     * Throws a typed API exception if the server returns a 4xx or 5xx response.
     *
     * @return PaginatedCollection<WebhookDeadLetterData>
     */
    public function deadLetters(): PaginatedCollection
    {
        /** @var PaginatedCollection<WebhookDeadLetterData> */
        return $this->connector->send(new ListWebhookDeadLettersRequest)->dtoOrFail();
    }

    /**
     * Replay a dead-lettered delivery by re-enqueuing its frozen envelope.
     *
     * Throws a typed API exception if the server returns a 4xx or 5xx response.
     */
    public function replayDeadLetter(string $deadLetterId): WebhookDeadLetterData
    {
        /** @var WebhookDeadLetterData */
        return $this->connector->send(new ReplayWebhookDeadLetterRequest($deadLetterId))->dtoOrFail();
    }

    /**
     * List the tenant's webhook delivery attempts.
     *
     * Throws a typed API exception if the server returns a 4xx or 5xx response.
     *
     * @return PaginatedCollection<WebhookDeliveryAttemptData>
     */
    public function deliveryAttempts(): PaginatedCollection
    {
        /** @var PaginatedCollection<WebhookDeliveryAttemptData> */
        return $this->connector->send(new ListWebhookDeliveryAttemptsRequest)->dtoOrFail();
    }
}
