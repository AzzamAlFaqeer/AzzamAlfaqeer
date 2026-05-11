<?php

namespace Reporting\Reports;

use InvalidArgumentException;
use Reporting\Contracts\ReportDefinitionInterface;

abstract class AbstractReport implements ReportDefinitionInterface
{
    protected function requireInt(array $input, string $key): int
    {
        if (!isset($input[$key]) || !is_numeric($input[$key])) {
            throw new InvalidArgumentException("Missing or invalid parameter: {$key}");
        }

        return (int) $input[$key];
    }

    protected function optionalString(array $input, string $key, string $default = ''): string
    {
        return isset($input[$key]) ? trim((string) $input[$key]) : $default;
    }
}

