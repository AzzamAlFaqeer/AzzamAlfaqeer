<?php

require_once __DIR__ . '/../reporting/bootstrap.php';

$config = reporting_config();
$bin = $config['jasperstarter_bin'];
$templatesDir = $config['templates_path'];
$compiledDir = $config['compiled_path'];

if (!is_dir($templatesDir)) {
    fwrite(STDERR, "Templates directory not found: {$templatesDir}\n");
    exit(1);
}

if (!is_dir($compiledDir) && !mkdir($compiledDir, 0775, true) && !is_dir($compiledDir)) {
    fwrite(STDERR, "Unable to create compiled directory: {$compiledDir}\n");
    exit(1);
}

$templates = glob($templatesDir . DIRECTORY_SEPARATOR . '*.jrxml') ?: [];
if ($templates === []) {
    fwrite(STDERR, "No jrxml templates found.\n");
    exit(1);
}

foreach ($templates as $template) {
    $baseName = basename($template, '.jrxml');
    $target = $compiledDir . DIRECTORY_SEPARATOR . $baseName . '.jasper';
    $cmd = escapeshellarg($bin) . ' cp ' . escapeshellarg($template) . ' -o ' . escapeshellarg($target);
    exec($cmd . ' 2>&1', $output, $code);
    if ($code !== 0) {
        fwrite(STDERR, "Failed compiling {$baseName}:\n" . implode(PHP_EOL, $output) . PHP_EOL);
        exit(1);
    }
    echo "Compiled: {$target}\n";
}

echo "All templates compiled successfully.\n";

