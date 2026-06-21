<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The live stream is not in a state that allows this action (`live_stream_state_conflict`).
 */
final class LiveStreamStateConflictException extends InvalidRequestException {}
