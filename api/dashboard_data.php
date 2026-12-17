<?php
/**
 * P25Reflector-Dashboard2 - Full Dashboard Data API
 * Returns all dashboard data for dynamic updates
 * Copyright (C) 2025-2026  Shane Daley, M0VUB Aka. ShaYmez
 */

// Load configuration and includes
if (!file_exists("../config/config.php")) {
    http_response_code(503);
    echo json_encode(['error' => 'Configuration not found']);
    exit();
}

include "../config/config.php";
include "../include/tools.php";
include "../include/functions.php";

// Set JSON header
header('Content-Type: application/json');
header('Cache-Control: no-cache, must-revalidate');

// Initialize data
$configs = getP25ReflectorConfig();
if (!defined("TIMEZONE")) {
    define("TIMEZONE", "UTC");
}

$logLines = getP25ReflectorLog();
$reverseLogLines = $logLines;
array_multisort($reverseLogLines, SORT_DESC);
$lastHeard = getLastHeard($reverseLogLines);
$gateways = getLinkedGateways($logLines);
$currentlyTXing = getCurrentlyTXing($logLines);

// Build response
$response = [
    'success' => true,
    'timestamp' => time(),
    'tx_status' => null,
    'last_heard' => [],
    'gateways' => [],
    'gateway_count' => count($gateways)
];

$txGateway = ($currentlyTXing !== null) ? $currentlyTXing['gateway'] : null;
$response['tx_status'] = txStatusPayload($currentlyTXing);

// Last Heard List (limit to 20 for performance)
$lastHeardLimit = min(20, count($lastHeard));
for ($i = 0; $i < $lastHeardLimit; $i++) {
    $heard = $lastHeard[$i];
    $heardItem = [
        'time' => htmlspecialchars($heard[0], ENT_QUOTES, 'UTF-8'),
        'callsign' => callsignForApi($heard[1]),
        'target' => htmlspecialchars($heard[2], ENT_QUOTES, 'UTF-8'),
        'gateway' => callsignForApi($heard[3]),
        'callsign_display' => formatCallsignForDisplay($heard[1]),
        'gateway_display' => formatCallsignForDisplay($heard[3])
    ];
    $qrz = getQrzLink($heard[1]);
    if ($qrz !== null) {
        $heardItem['qrz_link'] = $qrz;
    }
    $response['last_heard'][] = $heardItem;
}

// Gateway list. on_air is decided here so the browser does not match masked callsigns.
foreach ($gateways as $gateway) {
    $response['gateways'][] = gatewayPayload($gateway, $txGateway);
}

echo json_encode($response);
?>
