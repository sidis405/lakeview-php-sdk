<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Lakeview\Sdk\Data\TestAccountData;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\Requests\TestAccounts\CreateTestAccountRequest;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;
use Saloon\Laravel\Facades\Saloon;

/** @return array<string, mixed> */
function testAccountResource(): array
{
    return [
        'data' => [
            'id' => '42',
            'type' => 'test-accounts',
            'attributes' => [
                'token' => '12|lv_test',
                'expires_at' => '2026-12-11T22:00:00+00:00',
                'claim_url' => 'https://withlakeview.com/claim/abc',
                'mcp_url' => 'https://withlakeview.com/mcp',
                'claude_mcp_add' => 'claude mcp add --transport http lakeview https://withlakeview.com/mcp --header "Authorization: Bearer 12|lv_test"',
            ],
        ],
    ];
}

/** The app's `.env`, in a folder of its own, so the command never writes into the Testbench skeleton. */
function appEnvFile(?string $contents): string
{
    $folder = sys_get_temp_dir().'/lakeview-sdk-env-'.bin2hex(random_bytes(4));
    File::ensureDirectoryExists($folder);
    app()->useEnvironmentPath($folder);
    test()->envFolder = $folder;

    if ($contents !== null) {
        File::put($folder.'/.env', $contents);
    }

    return $folder.'/.env';
}

afterEach(function (): void {
    if (isset($this->envFolder)) {
        File::deleteDirectory($this->envFolder);
    }
});

it('Lakeview::testAccounts()->create() reads the account the server made', function (): void {
    Saloon::fake([CreateTestAccountRequest::class => MockResponse::make(testAccountResource(), 201)]);

    $account = Lakeview::testAccounts()->create();

    expect($account)->toBeInstanceOf(TestAccountData::class)
        ->and($account->id)->toBe('42')
        ->and($account->token)->toBe('12|lv_test')
        ->and($account->expiresAt)->toBe('2026-12-11T22:00:00+00:00')
        ->and($account->claimUrl)->toBe('https://withlakeview.com/claim/abc')
        ->and($account->mcpUrl)->toBe('https://withlakeview.com/mcp');
});

it('writes the test key to .env without a token on the call, and keeps the other lines', function (): void {
    Saloon::fake([CreateTestAccountRequest::class => MockResponse::make(testAccountResource(), 201)]);
    $env = appEnvFile("APP_NAME=Shop\nLAKEVIEW_SDK_BASE_URL=https://withlakeview.com/api/v1");

    $this->artisan('lakeview:test-account')
        ->expectsOutputToContain('https://withlakeview.com/claim/abc')
        ->expectsOutputToContain('2026-12-11T22:00:00+00:00')
        ->assertSuccessful();

    expect(File::get($env))->toBe("APP_NAME=Shop\nLAKEVIEW_SDK_BASE_URL=https://withlakeview.com/api/v1\nLAKEVIEW_SDK_TOKEN=\"12|lv_test\"\n");
    Saloon::assertSent(fn (CreateTestAccountRequest $request, Response $response): bool => $response->getPendingRequest()->headers()->get('Authorization') === null);
});

it('refuses to replace a token that is set already, unless forced', function (): void {
    Saloon::fake([CreateTestAccountRequest::class => MockResponse::make(testAccountResource(), 201)]);
    config()->set('lakeview-sdk.token', '7|lv_real');
    app()->forgetInstance(\Lakeview\Sdk\Lakeview::class);
    $env = appEnvFile("export LAKEVIEW_SDK_TOKEN=7|lv_real\nAPP_NAME=Shop\n");

    $this->artisan('lakeview:test-account')
        ->expectsOutputToContain('Run with --force')
        ->assertFailed();
    Saloon::assertNothingSent();
    expect(File::get($env))->toBe("export LAKEVIEW_SDK_TOKEN=7|lv_real\nAPP_NAME=Shop\n");

    $this->artisan('lakeview:test-account', ['--force' => true])->assertSuccessful();
    // The real key the app had stays off the keyless call.
    Saloon::assertSent(fn (CreateTestAccountRequest $request, Response $response): bool => $response->getPendingRequest()->headers()->get('Authorization') === null);
    expect(File::get($env))->toBe("LAKEVIEW_SDK_TOKEN=\"12|lv_test\"\nAPP_NAME=Shop\n");
});

it('makes the .env when the app has none', function (): void {
    Saloon::fake([CreateTestAccountRequest::class => MockResponse::make(testAccountResource(), 201)]);
    $env = appEnvFile(null);

    $this->artisan('lakeview:test-account')->assertSuccessful();

    expect(File::get($env))->toBe("LAKEVIEW_SDK_TOKEN=\"12|lv_test\"\n");
});

it('says why Lakeview refused, and writes nothing', function (): void {
    Saloon::fake([CreateTestAccountRequest::class => MockResponse::make(['errors' => [[
        'status' => '503',
        'code' => 'test_accounts_paused',
        'title' => 'Test accounts are paused',
        'detail' => 'Test accounts are paused for now. Sign up free instead.',
        'meta' => ['retryable' => true],
    ]]], 503, ['Retry-After' => '3600'])]);
    $env = appEnvFile("APP_NAME=Shop\n");

    $this->artisan('lakeview:test-account')
        ->expectsOutputToContain('Test accounts are paused for now. Sign up free instead.')
        ->assertFailed();

    // Said at once: a refusal is not waited out and tried again.
    Saloon::assertSentCount(1);
    expect($this->pauses())->toBe([])
        ->and(File::get($env))->toBe("APP_NAME=Shop\n");
});

it('prints the key when .env cannot be written, since the server shows it only once', function (): void {
    Saloon::fake([CreateTestAccountRequest::class => MockResponse::make(testAccountResource(), 201)]);
    $env = appEnvFile("APP_NAME=Shop\n");
    chmod($env, 0444);

    $this->artisan('lakeview:test-account')
        ->expectsOutputToContain('LAKEVIEW_SDK_TOKEN="12|lv_test"')
        ->expectsOutputToContain('https://withlakeview.com/claim/abc')
        ->assertFailed();

    chmod($env, 0644);
});
