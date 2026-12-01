<?php

declare(strict_types=1);

namespace PHPUnit\Framework;

class AssertionFailedError extends \RuntimeException
{
}

abstract class TestCase
{
    protected function fail(string $message = ''): void
    {
        throw new AssertionFailedError($message !== '' ? $message : 'Assertion failed');
    }

    protected function assertTrue(mixed $actual, string $message = ''): void
    {
        if ($actual !== true) {
            $this->fail($message !== '' ? $message : 'Failed asserting that value is true.');
        }
    }

    protected function assertFalse(mixed $actual, string $message = ''): void
    {
        if ($actual !== false) {
            $this->fail($message !== '' ? $message : 'Failed asserting that value is false.');
        }
    }

    protected function assertSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected !== $actual) {
            $this->fail($message !== '' ? $message : 'Failed asserting that two values are the same.');
        }
    }

    protected function assertNotSame(mixed $expected, mixed $actual, string $message = ''): void
    {
        if ($expected === $actual) {
            $this->fail($message !== '' ? $message : 'Failed asserting that two values are not the same.');
        }
    }

    protected function assertIsString(mixed $actual, string $message = ''): void
    {
        if (!is_string($actual)) {
            $this->fail($message !== '' ? $message : 'Failed asserting that value is a string.');
        }
    }

    protected function assertIsBool(mixed $actual, string $message = ''): void
    {
        if (!is_bool($actual)) {
            $this->fail($message !== '' ? $message : 'Failed asserting that value is a bool.');
        }
    }

    protected function assertNotFalse(mixed $actual, string $message = ''): void
    {
        if ($actual === false) {
            $this->fail($message !== '' ? $message : 'Failed asserting that value is not false.');
        }
    }

    protected function assertNotNull(mixed $actual, string $message = ''): void
    {
        if ($actual === null) {
            $this->fail($message !== '' ? $message : 'Failed asserting that value is not null.');
        }
    }

    protected function assertNotEmpty(mixed $actual, string $message = ''): void
    {
        if (empty($actual)) {
            $this->fail($message !== '' ? $message : 'Failed asserting that value is not empty.');
        }
    }

    protected function assertGreaterThan(int|float $expected, int|float $actual, string $message = ''): void
    {
        if (!($actual > $expected)) {
            $this->fail($message !== '' ? $message : 'Failed asserting that actual is greater than expected.');
        }
    }

    protected function assertGreaterThanOrEqual(int|float $expected, int|float $actual, string $message = ''): void
    {
        if (!($actual >= $expected)) {
            $this->fail($message !== '' ? $message : 'Failed asserting that actual is greater than or equal to expected.');
        }
    }

    protected function assertNull(mixed $actual, string $message = ''): void
    {
        if ($actual !== null) {
            $this->fail($message !== '' ? $message : 'Failed asserting that value is null.');
        }
    }

    protected function assertArrayHasKey(int|string $key, array $array, string $message = ''): void
    {
        if (!array_key_exists($key, $array)) {
            $this->fail($message !== '' ? $message : 'Failed asserting that the array has the key ' . $key . '.');
        }
    }

    protected function assertContains(mixed $needle, iterable $haystack, string $message = ''): void
    {
        foreach ($haystack as $item) {
            if ($item === $needle) {
                return;
            }
        }
        $export = is_array($haystack) ? var_export($haystack, true) : get_debug_type($haystack);
        $detail = 'Failed asserting that haystack ' . $export . ' contains needle ' . var_export($needle, true) . '.';
        $this->fail($message !== '' ? $message . ' (' . $detail . ')' : $detail);
    }

    protected function markTestSkipped(string $message = ''): never
    {
        throw new \RuntimeException('SKIPPED: ' . $message);
    }
}

