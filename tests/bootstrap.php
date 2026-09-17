<?php

declare(strict_types=1);

require __DIR__ . '/../autoload.php';

/** Thrown by the assert* helpers below; caught by run.php to report a failed test without dying. */
final class TestFailure extends \RuntimeException
{
}

function assertSame(mixed $expected, mixed $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new TestFailure(sprintf(
            '%sExpected %s, got %s',
            $message !== '' ? $message . ': ' : '',
            var_export($expected, true),
            var_export($actual, true),
        ));
    }
}

function assertTrue(bool $condition, string $message = 'Expected true'): void
{
    if (!$condition) {
        throw new TestFailure($message);
    }
}

function assertFalse(bool $condition, string $message = 'Expected false'): void
{
    if ($condition) {
        throw new TestFailure($message);
    }
}

function assertCount(int $expected, array $actual, string $message = ''): void
{
    $count = count($actual);
    if ($count !== $expected) {
        throw new TestFailure(sprintf(
            '%sExpected count %d, got %d',
            $message !== '' ? $message . ': ' : '',
            $expected,
            $count,
        ));
    }
}

function assertInstanceOf(string $expectedClass, mixed $actual, string $message = ''): void
{
    if (!($actual instanceof $expectedClass)) {
        throw new TestFailure(sprintf(
            '%sExpected instance of %s, got %s',
            $message !== '' ? $message . ': ' : '',
            $expectedClass,
            is_object($actual) ? get_class($actual) : gettype($actual),
        ));
    }
}
