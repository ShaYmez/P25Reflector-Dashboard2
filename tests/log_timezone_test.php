<?php
/**
 * A reflector that logs America/New_York must not be read as UTC.
 * December is EST (UTC-5), so 22:00 local is 03:00 UTC the next day.
 */
date_default_timezone_set('UTC');
define('TIMEZONE', 'America/New_York');
define('LOG_TIMEZONE', 'America/New_York');

require __DIR__ . '/../include/tools.php';
require __DIR__ . '/../include/functions.php';

$local = '2026-12-13 22:00:00';
$asUtc = new DateTime('2026-12-14 03:00:00', new DateTimeZone('UTC'));
if (logStampToUnix($local) !== $asUtc->getTimestamp()) {
    fwrite(STDERR, "FAIL: New York log stamp was read as UTC\n");
    exit(1);
}
if (logStampToUnix('2016-06-24 25:11:41') !== false) {
    fwrite(STDERR, "FAIL: an impossible hour was accepted as a log stamp\n");
    exit(1);
}
if (convertTimezone($local) !== $local) {
    fwrite(STDERR, "FAIL: display zone shifted a stamp that was already in TIMEZONE\n");
    exit(1);
}

$nyDate = (new DateTime('now', new DateTimeZone('America/New_York')))->format('Y-m-d');
$utcDate = (new DateTime('now', new DateTimeZone('UTC')))->format('Y-m-d');
$dir = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'p25-logtz-' . getmypid();
mkdir($dir);
file_put_contents($dir . DIRECTORY_SEPARATOR . 'P25Reflector-' . $nyDate . '.log', "M: 2026-12-13 22:00:00.000 test\n");
if ($utcDate !== $nyDate) {
    file_put_contents($dir . DIRECTORY_SEPARATOR . 'P25Reflector-' . $utcDate . '.log', "M: 2026-12-13 22:00:00.000 old\n");
}
$resolved = resolveReflectorLogFile($dir, 'P25Reflector');
if (basename($resolved) !== 'P25Reflector-' . $nyDate . '.log') {
    fwrite(STDERR, "FAIL: dated log file followed the PHP timezone instead of LOG_TIMEZONE: " . $resolved . "\n");
    exit(1);
}
echo "ok\n";
