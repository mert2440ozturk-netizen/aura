<?php

namespace Tests;

use App\Providers\AppServiceProvider;
use Illuminate\Cache\RateLimiter as CacheRateLimiter;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        config()->set([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
            'session.driver' => 'array',
            'cache.default' => 'array',
            'queue.default' => 'sync',
            'cache.limiter' => 'array',
        ]);

        DB::purge('sqlite');
        DB::setDefaultConnection('sqlite');

        Cache::store('array')->flush();

        $this->app->forgetInstance(
            CacheRateLimiter::class
        );

        RateLimiter::clearResolvedInstance(
            CacheRateLimiter::class
        );

        (new AppServiceProvider($this->app))->boot();

        if (
            DB::connection()->getDriverName()
            !== 'sqlite'
        ) {
            throw new \RuntimeException(
                'Automated tests must use SQLite.'
            );
        }
    }
}
