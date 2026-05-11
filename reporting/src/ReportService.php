<?php

namespace Reporting;

use Reporting\Exceptions\ReportException;

class ReportService
{
    private array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->ensureDirectory($this->config['compiled_path']);
        $this->ensureDirectory($this->config['output_path']);
    }

    public function generate(string $reportType, array $input): array
    {
        $report = ReportFactory::make($reportType);
        $report->validateParameters($input);
        $parameters = $report->buildParameters($input);

        $templatePath = $this->config['templates_path'] . DIRECTORY_SEPARATOR . $report->getTemplateName();
        if (!is_file($templatePath)) {
            throw new ReportException('Template file not found: ' . $templatePath);
        }

        $compiledPath = $this->config['compiled_path'] . DIRECTORY_SEPARATOR . basename($report->getTemplateName(), '.jrxml') . '.jasper';
        if (!is_file($compiledPath) || filemtime($templatePath) > filemtime($compiledPath)) {
            $this->compileTemplate($templatePath, $compiledPath);
        }

        $outputBaseName = $report->buildOutputFileName($input);
        $outputBasePath = $this->config['output_path'] . DIRECTORY_SEPARATOR . $outputBaseName;
        $format = strtolower((string) ($this->config['default_format'] ?? 'pdf'));
        $outputFilePath = $outputBasePath . '.' . $format;

        $cmd = [
            $this->config['jasperstarter_bin'],
            'pr',
            $compiledPath,
            '-f',
            $format,
            '-t',
            'postgres',
            '-H',
            (string) $this->config['db']['host'],
            '-n',
            (string) $this->config['db']['name'],
            '-u',
            (string) $this->config['db']['user'],
            '-p',
            (string) $this->config['db']['password'],
            '--db-port',
            (string) $this->config['db']['port'],
            '-o',
            $outputBasePath,
        ];

        foreach ($parameters as $key => $value) {
            $cmd[] = '-P';
            $cmd[] = $key . '=' . (string) $value;
        }

        $this->runCommand($cmd, 'JasperStarter report generation failed');

        if (!is_file($outputFilePath)) {
            throw new ReportException('Expected output file was not generated: ' . $outputFilePath);
        }

        return [
            'path' => $outputFilePath,
            'filename' => basename($outputFilePath),
            'mime' => 'application/pdf',
        ];
    }

    private function compileTemplate(string $templatePath, string $compiledPath): void
    {
        $cmd = [
            $this->config['jasperstarter_bin'],
            'cp',
            $templatePath,
            '-o',
            $compiledPath,
        ];

        $this->runCommand($cmd, 'JasperStarter template compilation failed');
    }

    private function runCommand(array $parts, string $errorPrefix): void
    {
        $command = implode(' ', array_map('escapeshellarg', $parts));
        $output = [];
        $exitCode = 0;
        exec($command . ' 2>&1', $output, $exitCode);

        if ($exitCode !== 0) {
            throw new ReportException($errorPrefix . PHP_EOL . implode(PHP_EOL, $output));
        }
    }

    private function ensureDirectory(string $path): void
    {
        if (!is_dir($path) && !mkdir($path, 0775, true) && !is_dir($path)) {
            throw new ReportException('Unable to create directory: ' . $path);
        }
    }
}

