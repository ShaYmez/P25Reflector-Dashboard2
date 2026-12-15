<?php
/**
 * A config that never defines LOG_TIMEZONE still reads the log as UTC,
 * even when PHP's default zone is the display zone.
 */
date_default_timezone_set('America/New_York');
define('TIMEZONE', 'America/New_York');

require __DIR__ . '/../include/tools.php';

$local = '2026-12-13 22:00:00';
$asUtc = new DateTime('2026-12-13 22:00:00', new DateTimeZone('UTC'));
if (logStampToUnix($local) !== $asUtc->getTimestamp()) {
    fwrite(STDERR, "FAIL: missing LOG_TIMEZONE followed the PHP default instead of UTC\n");
    exit(1);
}
echo "ok\n";
