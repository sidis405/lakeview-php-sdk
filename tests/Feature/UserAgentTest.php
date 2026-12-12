<?php

declare(strict_types=1);

use Lakeview\Sdk\Requests\GetCapabilitiesRequest;

it('names the SDK and its installed version in the User-Agent, so Lakeview can tell which versions call it', function (): void {
    $headers = fakeConnector()->createPendingRequest(new GetCapabilitiesRequest)->headers();

    // A git checkout is installed as its branch (`dev-main`), a release as its number.
    expect($headers->get('User-Agent'))->toMatch('~^lakeview-php-sdk/(\d+\.\d+\.\d+|unknown|dev-[\w./-]+)$~');
});
