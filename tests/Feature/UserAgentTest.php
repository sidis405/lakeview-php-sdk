<?php

declare(strict_types=1);

use Composer\InstalledVersions;
use Lakeview\Sdk\Requests\GetCapabilitiesRequest;

it('names the SDK and its installed version in the User-Agent, so Lakeview can tell which versions call it', function (): void {
    $version = ltrim((string) InstalledVersions::getPrettyVersion('lakeview/laravel-sdk'), 'v');

    $headers = fakeConnector()->createPendingRequest(new GetCapabilitiesRequest)->headers();

    expect($version)->not->toBe('')
        ->and($headers->get('User-Agent'))->toBe("lakeview-php-sdk/{$version}");
});
