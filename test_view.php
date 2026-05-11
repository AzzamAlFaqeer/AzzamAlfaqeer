<?php
$filters = [
    'date_from' => '', 'date_to' => '', 'user_id' => 0, 'action' => '', 'module' => '', 'entity_type' => '', 'entity_id' => 0,
    'request_id' => '', 'search' => '', 'has_details' => 0, 'no_details' => 0, 'sort' => 'newest', 'per_page' => 50,
];
$activeFiltersCount = 0;
$activeFiltersLabels = [];
$activeFilterResetValue = static function (string $key): int|string { return in_array($key, ['user_id', 'entity_id', 'has_details', 'no_details'], true) ? 0 : ''; };
$users = [];
$summary = ['events' => 0, 'users' => 0, 'actions' => 0];
$topModules = [];
$topActions = [];
$topUsers = [];
$topEntityTypes = [];
$rows = [];
$visibleRowsCount = 0;
function audit_report_label(string $value): string { return $value; }
function audit_report_filters_url(array $filters, array $overrides = []): string { return 'audit.php'; }
function audit_report_excerpt(string $value, int $limit = 180): string { return $value; }
function audit_report_entity_url_from_row(array $row, string $entityType, mixed $entityId): ?string { return null; }
function audit_report_json_value(mixed $value): string { return ''; }
function paginate($a,$b,$c,$d){ return ''; }
function report_print_url(array $overrides = []): string { return 'print.php'; }
include __DIR__ . '/modules/reports/audit_view.php';
