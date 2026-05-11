<?php
// generate_invoice_jrxml.php - Run: php scripts/generate_invoice_jrxml.php
$dir = __DIR__ . '/../reporting/templates';
$file = $dir . '/invoice.jrxml';

// Build the complete JRXML content
$content = '<?xml version="1.0" encoding="UTF-8"?>' . PHP_EOL;
$content .= '<jasperReport xmlns="http://jasperreports.sourceforge.net/jasperreports" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" name="invoice_report" pageWidth="595" pageHeight="842" columnWidth="515" leftMargin="40" rightMargin="40" topMargin="30" bottomMargin="30">' . PHP_EOL;
$content .= PHP_EOL;
$content .= '    