<?php

declare(strict_types=1);

namespace Lakeview\Sdk;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;
use Lakeview\Sdk\Http\GuzzleStorageGetSender;
use Lakeview\Sdk\Http\GuzzleStoragePutSender;
use Lakeview\Sdk\Http\Middleware\VerifyWebhookSignature;
use Lakeview\Sdk\Http\StorageGetSender;
use Lakeview\Sdk\Http\StoragePutSender;

/**
 * Module J: the Laravel integration.
 *
 * Merges and publishes `config/lakeview-sdk.php`, and binds the {@see Lakeview}
 * connector factory as a singleton wired from that config. The `Lakeview` facade
 * resolves this binding.
 */
class LakeviewSdkServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/lakeview-sdk.php', 'lakeview-sdk');

        $this->app->singleton(Lakeview::class, function (Application $app): Lakeview {
            /** @var array{base_url: string, token: ?string, retry: array{tries: int, interval: int}} $config */
            $config = $app['config']->get('lakeview-sdk');

            return new Lakeview(
                baseUrl: $config['base_url'],
                token: $config['token'] ?? null,
                tries: $config['retry']['tries'],
                retryInterval: $config['retry']['interval'],
                sender: $app->make(StoragePutSender::class),
                getSender: $app->make(StorageGetSender::class),
            );
        });

        $this->app->alias(Lakeview::class, 'lakeview-sdk');

        $this->app->bind(StoragePutSender::class, GuzzleStoragePutSender::class);
        $this->app->bind(StorageGetSender::class, GuzzleStorageGetSender::class);
    }

    public function boot(): void
    {
        /** @var Router $router */
        $router = $this->app->make(Router::class);
        $router->aliasMiddleware('lakeview.webhook', VerifyWebhookSignature::class);

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/lakeview-sdk.php' => $this->app->configPath('lakeview-sdk.php'),
            ], 'lakeview-sdk-config');
        }
    }
}
