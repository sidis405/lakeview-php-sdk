<?php

declare(strict_types=1);

namespace Lakeview\Sdk\Tests;

use Carbon\CarbonInterval;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Lakeview\Sdk\Facades\Lakeview;
use Lakeview\Sdk\LakeviewSdkServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;
use Saloon\Laravel\SaloonServiceProvider;

abstract class TestCase extends Orchestra
{
    /** @var list<CarbonInterval> */
    private array $slept = [];

    protected function setUp(): void
    {
        parent::setUp();

        Sleep::fake();
        Sleep::whenFakingSleep(function (CarbonInterval $duration): void {
            $this->slept[] = $duration;
        });

        // A storage transfer a test forgot to stub must fail, not reach the network.
        Http::preventStrayRequests();
    }

    /**
     * The exact delays slept so far. Every pause is the delay followed by a jitter sleep
     * of at most one second, so that pairing is asserted here for every test that reads them.
     *
     * @return list<int>
     */
    public function pauses(): array
    {
        $delays = [];

        foreach ($this->slept as $index => $duration) {
            if ($index % 2 === 0) {
                $delays[] = (int) $duration->totalMilliseconds;

                continue;
            }

            self::assertLessThanOrEqual(1_000_000, $duration->totalMicroseconds, 'Jitter exceeded one second.');
        }

        self::assertSame(count($delays) * 2, count($this->slept), 'Every pause must be followed by exactly one jitter sleep.');

        return $delays;
    }

    /**
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app): array
    {
        return [
            SaloonServiceProvider::class,
            LakeviewSdkServiceProvider::class,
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
