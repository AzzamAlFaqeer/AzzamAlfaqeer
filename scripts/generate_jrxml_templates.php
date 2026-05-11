<?php
// generate_jrxml_templates.php - Run: php scripts/generate_jrxml_templates.php
$dir = __DIR__ . '/../reporting/templates';
function w($f, $c) { file_put_contents($f, $c); echo "OK: " . basename($f) . "\n"; }
$t = '$P{P_TENANT_ID}';
$df = '$P{P_DATE_FROM}';
$dt = '$P{P_DATE_TO}';
$p = '$P{P_PRINTED_BY}';

// 1. PNL Report
$pnl = '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
$pnl .= '<jasperReport xmlns="http://jasperreports.sourceforge.net/jasperreports" name="pnl_report" pageWidth="595" pageHeight="842" columnWidth="515" leftMargin="40" rightMargin="40" topMargin="30" bottomMargin="30">' . "\n";
$pnl .= '    