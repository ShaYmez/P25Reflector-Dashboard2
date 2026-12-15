<?php
define('TIMEZONE', 'UTC');
define('LOG_TIMEZONE', 'UTC');
define('GDPR', true);
define('SHOWQRZ', true);

require __DIR__ . '/../include/tools.php';
require __DIR__ . '/../include/functions.php';

function logLine($ts, $msg) {
    return 'M: ' . $ts . '.000 ' . $msg . "\n";
}

$ts = '2026-12-13 22:00:00';
$now = logStampToUnix($ts) + 5;
$lines = array(
    logLine($ts, 'Currently linked repeaters:'),
    logLine($ts, '    GATEWAY: 1.1.1.1:42000 2/60'),
    logLine($ts, 'Transmission from M0ABC at GATEWAY to TG 9999'),
    "M: not-a-real-stamp Transmission from ZZ9ZZ at OTHER to TG 1\n",
);

$tx = getCurrentlyTXing($lines, $now);
$status = txStatusPayload($tx);
if ($status === null || $status['source'] !== 'M0A***' || $status['gateway'] !== 'GAT***' || isset($status['qrz_link'])) {
    fwrite(STDERR, "FAIL: GDPR payload still exposes a callsign or a QRZ link: " . json_encode($status) . "\n");
    exit(1);
}
$skewed = getCurrentlyTXing($lines, $now - 10);
if ($skewed === null || $skewed['source'] !== 'M0ABC') {
    fwrite(STDERR, "FAIL: a stamp a few seconds ahead of the server hid the transmission\n");
    exit(1);
}
if (strpos($status['source_display'], 'M0ABC') !== false || strpos($status['gateway_display'], 'GATEWAY') !== false) {
    fwrite(STDERR, "FAIL: display was not masked\n");
    exit(1);
}

$gateways = getLinkedGateways($lines);
if (count($gateways) !== 1) {
    fwrite(STDERR, "FAIL: expected one linked gateway\n");
    exit(1);
}
$item = gatewayPayload($gateways[0], $tx['gateway']);
if ($item['callsign'] !== 'GAT***' || $item['on_air'] !== true || strpos($item['callsign_display'], 'ON AIR') === false) {
    fwrite(STDERR, "FAIL: linked gateway was not masked or not marked on air: " . json_encode($item) . "\n");
    exit(1);
}
echo "ok\n";
