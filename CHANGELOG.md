# Changelog

All notable changes to this project will be documented in this file.

## [2.0.4] - 2026-12-15

### Fixed
- Log stamps and the dated log filename are read in `LOG_TIMEZONE` (the reflector clock). `TIMEZONE` stays display-only. Configs that do not set `LOG_TIMEZONE` still read logs as UTC, and re-running setup keeps that UTC log clock until the log timezone field is changed.
- GDPR masking and QRZ links apply on the first paint as well as the live poll. JSON callsign fields are the masked form, and display strings are escaped before they are written into the page.
- A bad timestamp in the log no longer takes the page down.
- The last-heard table shows 20 rows on the first paint, matching the API.
- Live refresh waits for the previous request, pauses while the tab is hidden, and defaults to 2 seconds (`LIVE_REFRESH_SECONDS`, minimum 1).
- The transmitting card no longer pulses as a whole. The red dot still pulses, and "On air" shows the duration, which ticks every second.
- The linked gateway that is carrying the current transmission is marked ON AIR.
- Setup prefills an existing config, keeps defines the wizard does not own, and stops instead of announcing success when the config file cannot be written.

---

## [2.0.3] - 2026-08-20

### Added
- SEO/AI: unique meta description, Open Graph, JSON-LD, `robots.txt`, `llms.txt`, `sitemap.php`, favicon.
- Layout options for community operators: `LAST_HEARD_FIRST` and `SHOW_SYSTEM_INFO` (defaults keep the current layout).
- Public INSTALL rewritten for independent P25Reflector hosts (virtual host, HTTPS, `master` branch, git ownership).

### Changed
- Apache examples disable directory indexes and deny `/config` and `/.git`.

### Removed
- Unused `api/tx_status.php`.

---

## [2.0.2] - 2026-08-20

### Fixed
- **Duplicate linked gateways** — Stop merging older "Currently linked" dumps when the newest dump is at the end of the log, and dedupe by callsign / IP:port (ignores keepalive counters such as `2/60`).
- **Logrotate / FileRotate=0** — Find `PREFIX-YYYY-MM-DD.log`, then `PREFIX.log`, then the newest `PREFIX-*.log`.
- **TX banner** — Consistent `TRANSMITTING...` wording.

### Removed
- Unused Chart.js CDN include.

---

## [2.0.1] - 2025-01-28

### Added
- Initial release of P25Reflector-Dashboard2
- Adapted from YSFReflector-Dashboard2 with same layout and methods
- Modern glass-morphism UI with Tailwind CSS
- Real-time monitoring with JavaScript polling (5-second intervals)
- Support for P25Reflector log format parsing
- Connected repeaters display
- Last heard list with transmission tracking
- System information display (CPU, temperature, disk usage)
- GDPR-compliant callsign anonymization
- QRZ.com integration for callsign lookups
- Responsive design for desktop, tablet, and mobile
- Initial setup wizard (setup.php)
- Logo support (local files or URL)
- 180-second transmission timeout for proper QSO handling
- Smart transmission end detection

### Technical Details
- PHP 7.4 - 8.3 compatible
- P25 log format: "Transmission from X at Y to TG Z"
- Gateway list format: "Currently linked repeaters:"
- End transmission marker: "Received end of transmission"

### Credits
- Based on YSFReflector-Dashboard2 by M0VUB
- Adapted for P25Reflector log format
