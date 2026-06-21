<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Facades;

use Illuminate\Support\Facades\Facade;
use Lakeview\Sdk\LakeviewConnector;
use Lakeview\Sdk\Resources\VideosResource;

/**
 * @method static LakeviewConnector connector()
 * @method static string baseUrl()
 * @method static VideosResource videos()
 *
 * @see \Lakeview\Sdk\Lakeview
 */
class Lakeview extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return \Lakeview\Sdk\Lakeview::class;
    }
}
