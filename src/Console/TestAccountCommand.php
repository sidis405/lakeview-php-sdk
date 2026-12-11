<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Console;

use Illuminate\Console\Command;
use Lakeview\Sdk\Exceptions\LakeviewRequestException;
use Lakeview\Sdk\Lakeview;
use Override;
use Saloon\Exceptions\Request\FatalRequestException;

/**
 * Gets a key for a 12-hour test account and writes it to the app's `.env`, so a developer or
 * their coding agent can try the SDK without signing up first.
 */
final class TestAccountCommand extends Command
{
    #[Override]
    protected $signature = 'lakeview:test-account {--force : Replace a LAKEVIEW_SDK_TOKEN that is set already}';

    #[Override]
    protected $description = 'Get a key for a 12-hour Lakeview test account and write it to .env';

    public function handle(Lakeview $lakeview): int
    {
        if (filled(config('lakeview-sdk.token')) && ! $this->option('force')) {
            $this->components->error('LAKEVIEW_SDK_TOKEN is set already. Run with --force to replace it with a test key.');

            return self::FAILURE;
        }

        try {
            $account = $lakeview->testAccounts()->create();
        } catch (LakeviewRequestException $exception) {
            $this->components->error($exception->detail ?? $exception->title ?? 'Lakeview refused the test account.');

            return self::FAILURE;
        } catch (FatalRequestException) {
            $this->components->error('Lakeview did not answer in time. Run the command again in a minute.');

            return self::FAILURE;
        }

        if (! $this->writeToken($account->token)) {
            // The server shows the key this once, so it is printed rather than lost.
            $this->components->error('.env could not be written. Put this line in it yourself:');
            $this->line('LAKEVIEW_SDK_TOKEN="'.$account->token.'"');
            $this->components->twoColumnDetail('Keep it from', $account->claimUrl);

            return self::FAILURE;
        }

        $this->components->info('The test key is in .env as LAKEVIEW_SDK_TOKEN.');

        if (app()->configurationIsCached()) {
            $this->components->warn('The config is cached, so the app reads the new key only after php artisan config:clear.');
        }

        $this->components->twoColumnDetail('Deleted with its Videos at', $account->expiresAt);
        $this->components->twoColumnDetail('Keep it from', $account->claimUrl);
        $this->line('  Videos carry a TEST mark and play only in embeds on localhost.');

        return self::SUCCESS;
    }

    /**
     * Replaces the LAKEVIEW_SDK_TOKEN line, or adds one, leaving the rest of the file as it was.
     * False when the file could not be written.
     */
    private function writeToken(string $token): bool
    {
        $path = app()->environmentFilePath();
        $contents = is_file($path) ? (string) file_get_contents($path) : '';
        // Quoted, because a Lakeview token has a `|` in it.
        $line = 'LAKEVIEW_SDK_TOKEN="'.$token.'"';

        $replaced = preg_replace_callback('/^[ \t]*(export[ \t]+)?LAKEVIEW_SDK_TOKEN[ \t]*=.*$/m', fn (): string => $line, $contents, 1, $count);

        if ($count === 0) {
            $replaced = $contents.($contents === '' || str_ends_with($contents, "\n") ? '' : "\n").$line."\n";
        }

        return @file_put_contents($path, $replaced) !== false;
    }
}
