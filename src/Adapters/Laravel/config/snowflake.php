<?php

declare(strict_types=1);

/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Epoch (in milliseconds)
    |--------------------------------------------------------------------------
    |
    | Default: 2024-01-01 00:00:00 UTC = 1704067200000 ms.
    | A recent epoch maximizes generator lifespan (~69 years from epoch).
    |
    */
    'epoch' => env('SNOWFLAKE_EPOCH', 1704067200000),

    /*
    |--------------------------------------------------------------------------
    | Worker ID
    |--------------------------------------------------------------------------
    |
    | Unique identifier for this node (0 - 31 with default 5 bits).
    | Set via environment variable or server-specific config.
    |
    */
    'worker_id' => env('SNOWFLAKE_WORKER_ID', 0),

    /*
    |--------------------------------------------------------------------------
    | Datacenter ID
    |--------------------------------------------------------------------------
    |
    | Unique identifier for the datacenter (0 - 31 with default 5 bits).
    |
    */
    'datacenter_id' => env('SNOWFLAKE_DATACENTER_ID', 0),

    /*
    |--------------------------------------------------------------------------
    | Bit Allocation
    |--------------------------------------------------------------------------
    |
    | Total must be less than 63 bits.
    |
    */
    'worker_bits' => env('SNOWFLAKE_WORKER_BITS', 5),
    'datacenter_bits' => env('SNOWFLAKE_DATACENTER_BITS', 5),
    'sequence_bits' => env('SNOWFLAKE_SEQUENCE_BITS', 12),

    /*
    |--------------------------------------------------------------------------
    | Sequence Resolver
    |--------------------------------------------------------------------------
    |
    | FQCN implementing Erikwang2013\Snowflake\Contracts\SequenceResolver.
    |
    */
    'sequence_resolver' => \Erikwang2013\Snowflake\Resolvers\SequentialSequenceResolver::class,

    /*
    |--------------------------------------------------------------------------
    | Clock Drift Tolerance (ms)
    |--------------------------------------------------------------------------
    |
    | Max backward clock movement before throwing ClockDriftException.
    | 0 = strict mode.
    |
    */
    'clock_tolerance_ms' => env('SNOWFLAKE_CLOCK_TOLERANCE_MS', 0),

    /*
    |--------------------------------------------------------------------------
    | Clock Drift Strategy
    |--------------------------------------------------------------------------
    |
    | Behavior when the backward jump exceeds clock_tolerance_ms:
    | 'throw' (default) = fail fast; 'wait' = block until the clock catches up.
    |
    */
    'clock_drift_strategy' => env('SNOWFLAKE_CLOCK_DRIFT_STRATEGY', 'throw'),

    /*
    |--------------------------------------------------------------------------
    | Clock Drift Wait Budget (ms)
    |--------------------------------------------------------------------------
    |
    | How long the 'wait' strategy blocks before giving up and throwing.
    | Must be greater than 0; ignored by 'throw'.
    |
    */
    'clock_drift_wait_ms' => env('SNOWFLAKE_CLOCK_DRIFT_WAIT_MS', 1000),

];
