<?php

declare(strict_types=1);

/**
 * Copyright (c) 2026 erik <erik@erik.xyz> — https://erik.xyz
 */

namespace Erikwang2013\Snowflake\Tests;

use PHPUnit\Framework\TestCase;
use Erikwang2013\Snowflake\Contracts\SequenceResolver;
use Erikwang2013\Snowflake\Resolvers\RandomSequenceResolver;
use Erikwang2013\Snowflake\Resolvers\RedisSequenceResolver;
use Erikwang2013\Snowflake\Resolvers\SequentialSequenceResolver;
use Erikwang2013\Snowflake\Snowflake;

/**
 * Snowflake::fromConfig factory: complete/partial configs, resolver
 * wiring and numeric validation.
 */
class ConfigFactoryTest extends TestCase
{
    public function testFullConfigRoundTrip(): void
    {
        $snowflake = Snowflake::fromConfig([
            'worker_id' => 3,
            'datacenter_id' => 7,
            'worker_bits' => 5,
            'datacenter_bits' => 5,
            'sequence_bits' => 12,
            'epoch' => 1704067200000,
            'sequence_resolver' => SequentialSequenceResolver::class,
            'clock_tolerance_ms' => 0,
        ]);
        $parsed = $snowflake->parseId($snowflake->id());

        $this->assertSame(3, $parsed['worker_id']);
        $this->assertSame(7, $parsed['datacenter_id']);
    }

    public function testEmptyConfigUsesDefaults(): void
    {
        $snowflake = Snowflake::fromConfig([]);
        $parsed = $snowflake->parseId($snowflake->id());

        $this->assertSame(0, $parsed['worker_id']);
        $this->assertSame(0, $parsed['datacenter_id']);
        $this->assertGreaterThanOrEqual(Snowflake::DEFAULT_EPOCH, $parsed['timestamp_ms']);
    }

    public function testPartialConfigAppliesOnlyGivenKeys(): void
    {
        $snowflake = Snowflake::fromConfig(['worker_id' => 5]);
        $parsed = $snowflake->parseId($snowflake->id());

        $this->assertSame(5, $parsed['worker_id']);
        $this->assertSame(0, $parsed['datacenter_id']);
    }

    public function testCustomBitsFromConfigRoundTrip(): void
    {
        $snowflake = Snowflake::fromConfig([
            'worker_id' => 100,
            'datacenter_id' => 90,
            'worker_bits' => 7,
            'datacenter_bits' => 7,
            'sequence_bits' => 10,
        ]);
        $parsed = $snowflake->parseId($snowflake->id());

        $this->assertSame(100, $parsed['worker_id']);
        $this->assertSame(90, $parsed['datacenter_id']);
    }

    public function testNumericStringValuesAreAccepted(): void
    {
        $snowflake = Snowflake::fromConfig([
            'worker_id' => '3',
            'datacenter_id' => '7',
            'epoch' => '1704067200000',
        ]);
        $parsed = $snowflake->parseId($snowflake->id());

        $this->assertSame(3, $parsed['worker_id']);
        $this->assertSame(7, $parsed['datacenter_id']);
    }

    public function testCustomResolverClassFromConfigIsUsed(): void
    {
        $snowflake = Snowflake::fromConfig([
            'sequence_resolver' => FixedSequenceResolver::class,
        ]);
        $parsed = $snowflake->parseId($snowflake->id());

        $this->assertSame(42, $parsed['sequence']);
    }

    public function testRandomResolverFromConfigWorks(): void
    {
        $snowflake = Snowflake::fromConfig([
            'sequence_resolver' => RandomSequenceResolver::class,
        ]);
        $parsed = $snowflake->parseId($snowflake->id());

        $this->assertGreaterThanOrEqual(0, $parsed['sequence']);
        $this->assertLessThanOrEqual(4095, $parsed['sequence']);
    }

    /**
     * Looped rather than fed by a @dataProvider: the PHP 8.0 job runs PHPUnit 9
     * (no attribute support) while PHPUnit 11 deprecates doc-comment metadata.
     */
    public function testFromConfigRejectsInvalidNumericValues(): void
    {
        foreach (self::invalidNumericConfigs() as $name => [$config, $messagePart]) {
            try {
                Snowflake::fromConfig($config);
                $this->fail("$name: expected InvalidArgumentException");
            } catch (\InvalidArgumentException $e) {
                $this->assertStringContainsString($messagePart, $e->getMessage(), $name);
            }
        }
    }

    /**
     * @return array<string, array{array<string, mixed>, string}> config and the
     *                                                             expected fragment of the message
     */
    public static function invalidNumericConfigs(): array
    {
        return [
            'string worker_id' => [['worker_id' => 'abc'], 'worker_id'],
            'fractional worker_id' => [['worker_id' => 3.7], 'worker_id'],
            'huge float worker_id' => [['worker_id' => 1e30], 'worker_id'],
            'string datacenter_id' => [['datacenter_id' => 'x'], 'datacenter_id'],
            'fractional datacenter_id' => [['datacenter_id' => 2.5], 'datacenter_id'],
            'string epoch' => [['epoch' => 'nope'], 'epoch'],
            'fractional epoch' => [['epoch' => 1704067200000.5], 'epoch'],
            'zero epoch' => [['epoch' => 0], 'epoch'],
            'negative epoch' => [['epoch' => -1], 'epoch'],
            'huge float epoch' => [['epoch' => 1e30], 'epoch'],
            'infinite worker_id' => [['worker_id' => INF], 'worker_id'],
            'nan worker_id' => [['worker_id' => NAN], 'worker_id'],
            'int-overflow string worker_id' => [['worker_id' => '9223372036854775808'], 'outside the platform integer range'],
            'negative int-overflow string epoch' => [['epoch' => '-9223372036854775809'], 'outside the platform integer range'],
        ];
    }

    public function testFromConfigPreservesBoundaryIntegerValues(): void
    {
        // PHP_INT_MAX / PHP_INT_MIN must reach the range checks intact instead
        // of being rounded through float and cast to the opposite sign.
        foreach ([PHP_INT_MAX, PHP_INT_MIN, (string) PHP_INT_MAX, (string) PHP_INT_MIN] as $value) {
            try {
                Snowflake::fromConfig(['worker_id' => $value]);
                $this->fail('Expected InvalidWorkerIdException');
            } catch (\Erikwang2013\Snowflake\Exceptions\InvalidWorkerIdException $e) {
                $this->assertSame((int) $value, $e->workerId);
                $this->assertSame(31, $e->maxWorkerId);
            }
        }
    }

    public function testFromConfigRejectsUnknownResolverClass(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must exist and implement');

        Snowflake::fromConfig(['sequence_resolver' => 'Some\\Unknown\\Class']);
    }

    public function testFromConfigRejectsResolverNotImplementingInterface(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('must exist and implement');

        Snowflake::fromConfig(['sequence_resolver' => \stdClass::class]);
    }

    public function testFromConfigRejectsResolverWithRequiredConstructorArguments(): void
    {
        // RedisSequenceResolver implements the interface but requires a client;
        // instantiation must fail as a config error, not an ArgumentCountError
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('could not be instantiated');

        Snowflake::fromConfig(['sequence_resolver' => RedisSequenceResolver::class]);
    }

    public function testFromConfigRejectsAbstractResolverClass(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('could not be instantiated');

        Snowflake::fromConfig(['sequence_resolver' => AbstractConfigResolver::class]);
    }

    public function testFromConfigRejectsOutOfRangeBitConfig(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        Snowflake::fromConfig(['worker_bits' => 32, 'datacenter_bits' => 32]);
    }

    public function testFromConfigAcceptsLeadingZeroIntegerStrings(): void
    {
        $snowflake = Snowflake::fromConfig(['worker_id' => '03', 'datacenter_id' => '007']);
        $parsed = $snowflake->parseId($snowflake->id());

        $this->assertSame(3, $parsed['worker_id']);
        $this->assertSame(7, $parsed['datacenter_id']);
    }

    public function testFromConfigRejectsFractionalWorkerBits(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('worker_bits');

        Snowflake::fromConfig(['worker_id' => 31, 'worker_bits' => 5.9]);
    }

    public function testFromConfigRejectsNonStringResolver(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('sequence_resolver');

        Snowflake::fromConfig(['sequence_resolver' => 123]);
    }
}

abstract class AbstractConfigResolver implements SequenceResolver
{
}
