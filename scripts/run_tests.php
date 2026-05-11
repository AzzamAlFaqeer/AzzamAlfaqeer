<?php

declare(strict_types=1);

ob_start();

$root = realpath(__DIR__ . '/..');
if ($root === false) {
    fwrite(STDERR, "Unable to resolve project root.\n");
    exit(1);
}

require_once $root . DIRECTORY_SEPARATOR . 'tests' . DIRECTORY_SEPARATOR . 'bootstrap.php';

$testFiles = [];
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root . DIRECTORY_SEPARATOR . 'tests', FilesystemIterator::SKIP_DOTS)
);

foreach ($iterator as $fileInfo) {
    if (!$fileInfo->isFile()) {
        continue;
    }

    if (strtolower($fileInfo->getExtension()) !== 'php') {
        continue;
    }

    if ($fileInfo->getFilename() === 'bootstrap.php' || $fileInfo->getFilename() === 'PHPUnitStub.php') {
        continue;
    }

    $testFiles[] = $fileInfo->getPathname();
}

sort($testFiles);
foreach ($testFiles as $file) {
    require_once $file;
}

$declared = get_declared_classes();
$testClasses = [];
foreach ($declared as $className) {
    $reflection = new ReflectionClass($className);
    if ($reflection->isAbstract()) {
        continue;
    }
    if ($reflection->getNamespaceName() !== 'PHPUnit\\Framework' && $reflection->isSubclassOf('PHPUnit\\Framework\\TestCase')) {
        $testClasses[] = $className;
    }
}

sort($testClasses);
$failures = 0;
$skips = 0;
$testsRun = 0;

foreach ($testClasses as $className) {
    $reflection = new ReflectionClass($className);
    foreach ($reflection->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
        if (!str_starts_with($method->getName(), 'test')) {
            continue;
        }

        $testsRun++;
        $instance = $reflection->newInstance();

        $setUp = $reflection->hasMethod('setUp') ? $reflection->getMethod('setUp') : null;
        $tearDown = $reflection->hasMethod('tearDown') ? $reflection->getMethod('tearDown') : null;

        try {
            if ($setUp && $setUp->isProtected()) {
                $setUp->setAccessible(true);
                $setUp->invoke($instance);
            }

            $method->invoke($instance);
            echo '[OK] ' . $className . '::' . $method->getName() . PHP_EOL;
        } catch (Throwable $e) {
            if (str_starts_with($e->getMessage(), 'SKIPPED: ')) {
                $skips++;
                echo '[SKIP] ' . $className . '::' . $method->getName() . ' - ' . substr($e->getMessage(), 9) . PHP_EOL;
            } else {
                $failures++;
                echo '[FAIL] ' . $className . '::' . $method->getName() . ' - ' . $e->getMessage() . PHP_EOL;
            }
        } finally {
            if ($tearDown && $tearDown->isProtected()) {
                $tearDown->setAccessible(true);
                try {
                    $tearDown->invoke($instance);
                } catch (Throwable $e) {
                    $failures++;
                    echo '[FAIL] ' . $className . '::tearDown - ' . $e->getMessage() . PHP_EOL;
                }
            }
        }
    }
}

echo 'Tests run: ' . $testsRun . PHP_EOL;
echo 'Skipped: ' . $skips . PHP_EOL;
echo 'Failures: ' . $failures . PHP_EOL;

exit($failures > 0 ? 1 : 0);
