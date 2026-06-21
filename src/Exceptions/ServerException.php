<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Exceptions;

/**
 * The category base for an unexpected server-side failure (`meta.category` = `server`).
 */
abstract class ServerException extends LakeviewRequestException {}
