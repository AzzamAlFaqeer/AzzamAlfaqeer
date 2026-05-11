<?php
// Generate JRXML templates
$dir = __DIR__ . '/../reporting/templates';
$t = '$P{P_TENANT_ID}';
$df = '$P{P_DATE_FROM}';
$dt = '$P{P_DATE_TO}';

$pnl = '<?xml version="1.0" encoding="UTF-8"?>
<jasperReport xmlns="http://jasperreports.sourceforge.net/jasperreports" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance" name="pnl_report" pageWidth="595" pageHeight="842" columnWidth="515" leftMargin="40" rightMargin="40" topMargin="30" bottomMargin="30" uuid="pnl-001">
    