<?php

declare(strict_types=1);

namespace Lakeview\Sdk;

/**
 * Names of webhook events that need their own handling. Both restream events carry the
 * live stream as `data`, and the destination's `destination_id` and `reason` in `meta`.
 */
final class WebhookEvent
{
    public const string LIVESTREAM_RESTREAM_FAILED = 'livestream.restream_failed';

    public const string LIVESTREAM_RESTREAM_RECOVERED = 'livestream.restream_recovered';
}
