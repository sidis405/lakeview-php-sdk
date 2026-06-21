<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Tests;

use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewSdkServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Saloon\Laravel\SaloonServiceProvider;
use Spatie\LaravelData\LaravelDataServiceProvider;

abstract class TestCase extends Orchestra
{
    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            SaloonServiceProvider::class,
            LakeviewSdkServiceProvider::class,
            LaravelDataServiceProvider::class,
        ];
    }

    /**
     * @return array<string, class-string>
     */
    protected function getPackageAliases($app): array
    {
        return [
            'Lakeview' => Lakeview::class,
        ];
    }
}
