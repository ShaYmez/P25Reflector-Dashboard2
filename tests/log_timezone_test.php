<?php
/**
 * A reflector that logs America/New_York must not be read as UTC.
 * December is EST (UTC-5), so 22:00 local is 03:00 UTC the next day.
 */
define('TIMEZONE', 'America/New_York');
define('LOG_TIMEZONE', 'America/New_York');

require __DIR__ . '/../include/tools.php';

$local = '2026-12-13 22:00:00';
$asUtc = new DateTime('2026-12-14 03:00:00', new DateTimeZone('UTC'));
if (logStampToUnix($local) !== $asUtc->getTimestamp()) {
    fwrite(STDERR, "FAIL: New York log stamp was read as UTC\n");
    exit(1);
}
if (convertTimezone($local) !== $local) {
    fwrite(STDERR, "FAIL: display zone shifted a stamp that was already in TIMEZONE\n");
    exit(1);
}
echo "ok\n";
