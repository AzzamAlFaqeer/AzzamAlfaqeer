<?php
require_once __DIR__ . '/vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

function export_to_pdf(string $html, string $filename, string $paper = 'A4', string $orientation = 'portrait'): void
{
    $options = new Options();
    $options->set('isRemoteEnabled', true);
    $options->set('isPhpEnabled', true);
    
    $dompdf = new Dompdf($options);
    $dompdf->setPaper($paper, $orientation);
    
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->render();
    
    $dompdf->stream($filename . '.pdf', [
        'Attachment' => true,
    ]);
}

function download_as_pdf(string $html, string $filename, string $paper = 'A4', string $orientation = 'portrait'): void
{
    $options = new Options();
    $options->set('isRemoteEnabled', true);
    $options->set('isPhpEnabled', true);
    
    $dompdf = new Dompdf($options);
    $dompdf->setPaper($paper, $orientation);
    
    $fullHtml = '<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>' . htmlspecialchars($filename) . '</title>
    <style>
        body { font-family: Tahoma, sans-serif; font-size: 12px; }
        table { border-collapse: collapse; width: 100%; }
        th, td { border: 1px solid #000; padding: 4px; text-align: center; }
        th { background: #eee; }
    </style>
</head>
<body>' . $html . '</body>
</html>';
    
    $dompdf->loadHtml($fullHtml, 'UTF-8');
    $dompdf->render();
    
    $dompdf->stream($filename . '.pdf', [
        'Attachment' => true,
    ]);
}

function get_pdf_bytes(string $html, string $paper = 'A4', string $orientation = 'portrait'): string
{
    $options = new Options();
    $options->set('isRemoteEnabled', true);
    $options->set('isPhpEnabled', true);
    
    $dompdf = new Dompdf($options);
    $dompdf->setPaper($paper, $orientation);
    
    $dompdf->loadHtml($html, 'UTF-8');
    $dompdf->render();
    
    return $dompdf->output();
}