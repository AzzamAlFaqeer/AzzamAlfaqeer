<?php

namespace Reporting\Contracts;

interface ReportDefinitionInterface
{
    public function getType(): string;

    public function getTemplateName(): string;

    public function validateParameters(array $input): void;

    public function buildParameters(array $input): array;

    public function buildOutputFileName(array $input): string;
}

