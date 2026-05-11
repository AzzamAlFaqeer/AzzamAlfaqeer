<?php

function export_to_csv(array $data, string $filename, array $headers = []): void
{
    $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $filename) . '.csv';
    
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    if (!empty($headers)) {
        fputcsv($output, $headers);
    }
    
    foreach ($data as $row) {
        $values = [];
        foreach ($row as $value) {
            $values[] = is_numeric($value) ? $value : $value;
        }
        fputcsv($output, $values);
    }
    
    fclose($output);
    exit;
}

function array_to_csv_string(array $data, array $headers = []): string
{
    $output = fopen('php://memory', 'w');
    
    if (!empty($headers)) {
        fputcsv($output, $headers);
    }
    
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    rewind($output);
    $csv = stream_get_contents($output);
    fclose($output);
    
    return $csv;
}

function download_csv(array $data, string $filename, array $headers = []): void
{
    $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $filename) . '.csv';
    
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    $output = fopen('php://output', 'w');
    
    fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
    
    if (!empty($headers)) {
        fputcsv($output, $headers);
    }
    
    foreach ($data as $row) {
        fputcsv($output, array_values($row));
    }
    
    fclose($output);
    exit;
}