<?php

declare(strict_types=1);

/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 */

namespace Erikwang2013\Snowflake\Adapters\ThinkPHP;

use think\Service as BaseService;

class Service extends BaseService
{
    public function register(): void
    {
        // Shared binding: the generator keeps lastTimestamp and the sequence
        // cursor, so resolving a fresh instance per injection could hand out
        // duplicate IDs within the same millisecond. ThinkPHP's make() caches
        // bound closures in $instances, so a two-argument bind() is already
        // shared; the class name is aliased to the same binding so DI, app()
        // and the Facade all resolve that single cached instance.
        $this->app->bind('snowflake', function () {
            return \Erikwang2013\Snowflake\Snowflake::fromConfig(
                $this->app->config->get('snowflake', [])
            );
        });

        $this->app->bind(\Erikwang2013\Snowflake\Snowflake::class, 'snowflake');
    }
}
