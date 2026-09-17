<?php

declare(strict_types=1);

/**
 * Zero-dependency test runner: no PHPUnit, no Composer. Discovers every *Test.php file in this
 * directory, instantiates each class ending in "Test", and calls its public test* methods.
 *
 * Usage: php tests/run.php
 */

require __DIR__ . '/bootstrap.php';

$testFiles = glob(__DIR__ . '/*Test.php');
sort($testFiles);

foreach ($testFiles as $file) {
    require $file;
}

$passed = 0;
$failures = [];

foreach (get_declared_classes() as $class) {
    if (!str_ends_with($class, 'Test')) {
        continue;
    }

    $reflection = new ReflectionClass($class);
    if ($reflection->isAbstract() || !$reflection->hasMethod('__construct')) {
        // allow classes without an explicit constructor too
    }

    $instance = $reflection->newInstance();

    foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if (!str_starts_with($method->getName(), 'test')) {
            continue;
        }

        try {
            $method->invoke($instance);
            $passed++;
            echo '.';
        } catch (TestFailure $e) {
            $failures[] = sprintf('%s::%s — %s', $class, $method->getName(), $e->getMessage());
            echo 'F';
        } catch (\Throwable $e) {
            $failures[] = sprintf(
                '%s::%s — unexpected %s: %s',
                $class,
                $method->getName(),
                get_class($e),
                $e->getMessage(),
            );
            echo 'E';
        }
    }
}

echo "\n\n" . $passed . ' passed, ' . count($failures) . " failed\n";

foreach ($failures as $failure) {
    echo '- ' . $failure . "\n";
}

exit(count($failures) > 0 ? 1 : 0);
