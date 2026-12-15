<?php
/**
 * P25Reflector-Dashboard2 - Core Functions
 * Functions for reading and parsing P25Reflector logs
 * Copyright (C) 2025-2026  Shane Daley, M0VUB Aka. ShaYmez
 */

// Constants for log parsing
define('MAX_CALLSIGN_LENGTH', 11);

function getP25ReflectorVersion() {
    $filename = P25REFLECTORPATH."/P25Reflector";
    // Validate that the path exists and is executable
    if (!file_exists($filename) || !is_executable($filename)) {
        return getP25ReflectorFileVersion();
    }
    exec(escapeshellcmd($filename)." -v 2>&1", $output);
    if (isset($output[0]) && !startsWith(substr($output[0],21,8),"20")) {
        return getP25ReflectorFileVersion();
    } else {
        return isset($output[0]) ? substr($output[0],21,8)." (compiled ".getP25ReflectorFileVersion().")" : "Unknown";
    }
}

function getP25ReflectorFileVersion() {
    $filename = P25REFLECTORPATH."/P25Reflector";
    if (file_exists($filename)) {
        return date("d M Y", filectime($filename));
    }
    return "Unknown";
}

function getGitVersion(){
    if (file_exists(".git")) {
        exec("git rev-parse --short HEAD", $output);
        if (isset($output[0]) && !empty($output[0])) {
            $commitHash = htmlspecialchars($output[0], ENT_QUOTES, 'UTF-8');
            return 'GitID #<a href="https://github.com/ShaYmez/P25Reflector-Dashboard2/commit/'.$commitHash.'" target="_blank">'.$commitHash.'</a>';
        }
        return 'GitID unknown';
    } else {
        return 'GitID unknown';
    }
}

function getP25ReflectorConfig() {
    $conf = array();
    $configPath = P25REFLECTORINIPATH."/".P25REFLECTORINIFILENAME;
    
    // Check if file exists and is readable
    if (!file_exists($configPath)) {
        error_log("P25Reflector config file not found: " . $configPath);
        return $conf;
    }
    
    if (!is_readable($configPath)) {
        error_log("P25Reflector config file not readable: " . $configPath);
        return $conf;
    }
    
    if ($configs = fopen($configPath, 'r')) {
        while ($config = fgets($configs)) {
            array_push($conf, trim ( $config, " \t\n\r\0\x0B"));
        }
        fclose($configs);
    }
    return $conf;
}

function getConfigItem($section, $key, $configs) {
    if (empty($configs) || !is_array($configs)) {
        return '';
    }
    
    // Validate and sanitize section and key parameters
    // Only allow alphanumeric characters, underscores, and hyphens
    if (!is_string($section) || !is_string($key)) {
        return '';
    }
    
    // Remove any characters that could be used for injection
    $section = preg_replace('/[^a-zA-Z0-9_-]/', '', $section);
    $key = preg_replace('/[^a-zA-Z0-9_-]/', '', $key);
    
    if (empty($section) || empty($key)) {
        return '';
    }
    
    $sectionIndex = array_search("[" . $section . "]", $configs);
    if ($sectionIndex === false) {
        return '';
    }
    
    $sectionpos = $sectionIndex + 1;
    $len = count($configs);
    
    while($sectionpos < $len) {
        if (startsWith($configs[$sectionpos],"[")) {
            return '';
        }
        if (startsWith($configs[$sectionpos], $key."=")) {
            return substr($configs[$sectionpos], strlen($key) + 1);
        }
        $sectionpos++;
    }
    return '';
}

/**
 * Resolve the reflector log file for dated G4KLX logs, logrotate (PREFIX.log),
 * or the newest PREFIX-*.log. Do not glob PREFIX*.log — that would match
 * other FileRoot names in the same directory (e.g. P25ReflectorCHATTERBOX).
 */
function resolveReflectorLogFile($logDir, $logPrefix) {
    $logDir = rtrim($logDir, "/\\");
    $dated = $logDir . "/" . $logPrefix . "-" . (new DateTime('now', logTimeZone()))->format('Y-m-d') . ".log";
    if (is_readable($dated)) {
        return $dated;
    }
    $plain = $logDir . "/" . $logPrefix . ".log";
    if (is_readable($plain)) {
        return $plain;
    }
    $matches = glob($logDir . "/" . $logPrefix . "-*.log");
    if ($matches) {
        usort($matches, function ($a, $b) {
            return filemtime($b) - filemtime($a);
        });
        foreach ($matches as $file) {
            if (is_readable($file)) {
                return $file;
            }
        }
    }
    return $dated;
}

function parseLinkedPeerLine($logLine) {
    $timestamp = substr($logLine, 3, 19);
    $rest = trim(substr($logLine, 27));
    if (preg_match('/^([A-Za-z0-9\/\-]+)\s*:\s*(\S+)/', $rest, $m)) {
        return array(
            'callsign' => $m[1],
            'timestamp' => $timestamp,
            'ipport' => $m[2]
        );
    }
    return array(
        'callsign' => trim(substr($logLine, 31, 10)),
        'timestamp' => $timestamp,
        'ipport' => trim(substr($logLine, 31))
    );
}

function addUniqueLinkedPeer(&$peers, $peer) {
    $callsign = trim($peer['callsign']);
    if ($callsign === '') {
        return;
    }
    foreach ($peers as $existing) {
        if (trim($existing['callsign']) === $callsign) {
            return;
        }
        if (!empty($peer['ipport']) && $existing['ipport'] === $peer['ipport']) {
            return;
        }
    }
    $peers[] = $peer;
}

function getP25ReflectorLog() {
    $logPath = resolveReflectorLogFile(P25REFLECTORLOGPATH, P25REFLECTORLOGPREFIX);
    $logLines = array();
    if (file_exists($logPath) && is_readable($logPath)) {
        if ($log = fopen($logPath, 'r')) {
            while ($logLine = fgets($log)) {
                if (startsWith($logLine, "M:")) {
                    array_push($logLines, $logLine);
                }
            }
            fclose($log);
        }
    }
    return $logLines;
}

function getLastHeard($logLines) {
    //returns last heard list from log
    $lastHeard = array();
    $heardCalls = array();
    $heardList = getHeardList($logLines);
    foreach ($heardList as $listElem) {
        if(array_search($listElem[1], $heardCalls) === false) {
            array_push($heardCalls, $listElem[1]);
            array_push($lastHeard, $listElem);
        }
    }
    return $lastHeard;
}

function isNoiseLogLine($logLine) {
    return (strpos($logLine,"Data from") !== false || strpos($logLine,"Received command") !== false || 
            strpos($logLine,"blocked") !== false || strpos($logLine,"Reload the Blacklist from File") !== false || 
            strpos($logLine,"server status enquiry from") !== false || 
            strpos($logLine,"Data received from an unknown source") !== false);
}

function isTransmissionEndLine($logLine) {
    return (strpos($logLine,"end of transmission") !== false || strpos($logLine,"watchdog has expired") !== false);
}

function getHeardList($logLines) {
    // P25 log format: "M: 2025-01-01 12:34:56.789 Transmission from CALLSIGN at GATEWAY to TG 12345"
    // or: "M: 2025-01-01 12:34:56.789 Transmission from CALLSIGN at GATEWAY to 12345"
    $heardList = array();
    $dttxend = "";
    
    foreach ($logLines as $logLine) {
        // Filter out noise lines
        if (isNoiseLogLine($logLine)) {
            continue;
        }
        
        // Check for transmission data: "Transmission from X at Y to TG Z" or "Transmission from X at Y to Z"
        if (strpos($logLine, "Transmission from") !== false && 
            strpos($logLine, " at ") !== false && 
            strpos($logLine, " to ") !== false) {
            
            $duration = "transmitting";
            $timestamp = substr($logLine, 3, 19);
            try {
                $dttimestamp = new DateTime($timestamp, logTimeZone());
            } catch (Exception $e) {
                continue;
            }
            if ($dttxend !== "") {
                $duration = $dttimestamp->diff($dttxend)->format("%s");
            }
            
            // Extract: "Transmission from CALLSIGN at GATEWAY to TG 12345"
            // Pattern: after "from " to " at "
            $fromPos = strpos($logLine, "Transmission from ");
            if ($fromPos !== false) {
                $afterFrom = substr($logLine, $fromPos + 18); // After "Transmission from "
                $atPos = strpos($afterFrom, " at ");
                $toPos = strpos($afterFrom, " to ");
                
                if ($atPos !== false && $toPos !== false && $toPos > $atPos) {
                    // Extract callsign (from start to " at ")
                    $callsign = trim(substr($afterFrom, 0, $atPos));
                    
                    // Extract gateway (from " at " to " to ")
                    $gateway = trim(substr($afterFrom, $atPos + 4, $toPos - $atPos - 4));
                    
                    // Extract target (after " to ")
                    $target = trim(substr($afterFrom, $toPos + 4));
                    
                    // Callsign should be reasonable length
                    if (strlen($callsign) < MAX_CALLSIGN_LENGTH && strlen($callsign) > 0) {
                        array_push($heardList, array(convertTimezone($timestamp), $callsign, $target, $gateway, $duration));
                    }
                }
            }
        }
        
        // Track transmission end times for duration calculation
        if(isTransmissionEndLine($logLine)) {
            $txend = substr($logLine, 3, 19);
            try {
                $dttxend = new DateTime($txend, logTimeZone());
            } catch (Exception $e) {
                $dttxend = "";
            }
        }
    }
    return $heardList;
}

function getCurrentlyTXing($logLines, $now = null) {
    if ($now === null) {
        $now = time();
    } else {
        $now = (int)$now;
    }
    // Get the most recent transmission from the log
    // A station is considered "TXing" if:
    // 1. They have transmitted within the last 180 seconds
    // 2. There is no transmission end marker after their most recent transmission data
    $txTimeout = 180; // seconds
    $mostRecentTX = null;
    
    // Find the most recent transmission data line to determine current transmitter
    $currentCallsign = null;
    $currentTarget = null;
    $currentGateway = null;
    $mostRecentTXIndex = -1;
    $mostRecentTXTime = null;
    $mostRecentTXStamp = null;
    
    for ($i = count($logLines) - 1; $i >= 0; $i--) {
        $logLine = $logLines[$i];
        
        // Filter out noise log lines
        if (isNoiseLogLine($logLine)) {
            continue;
        }
        
        // Skip transmission end markers in this pass
        if (isTransmissionEndLine($logLine)) {
            continue;
        }
        
        // Check for transmission data
        if (strpos($logLine, "Transmission from") !== false && 
            strpos($logLine, " at ") !== false && 
            strpos($logLine, " to ") !== false) {
            
            $timestamp = substr($logLine, 3, 19);
            
            // Extract callsign
            $fromPos = strpos($logLine, "Transmission from ");
            if ($fromPos !== false) {
                $afterFrom = substr($logLine, $fromPos + 18);
                $atPos = strpos($afterFrom, " at ");
                $toPos = strpos($afterFrom, " to ");
                
                if ($atPos !== false && $toPos !== false && $toPos > $atPos) {
                    $callsign = trim(substr($afterFrom, 0, $atPos));
                    
                    // Only process if callsign is valid length
                    if (strlen($callsign) < MAX_CALLSIGN_LENGTH && strlen($callsign) > 0) {
                        // Parse timestamp and check if it's recent. The window is from this latest data line.
                        $txUnix = logStampToUnix($timestamp);
                        if ($txUnix === false) {
                            continue;
                        }
                        $diff = $now - $txUnix;
                        
                        // The window is this latest line. Allow a small clock skew so a stamp a few seconds ahead still counts.
                        if ($diff >= -30 && $diff <= $txTimeout) {
                            // Found most recent transmission data - record details
                            $mostRecentTXIndex = $i;
                            $mostRecentTXTime = $txUnix;
                            $mostRecentTXStamp = $timestamp;
                            $currentCallsign = $callsign;
                            
                            // Extract gateway
                            $currentGateway = trim(substr($afterFrom, $atPos + 4, $toPos - $atPos - 4));
                            
                            // Extract target
                            $currentTarget = trim(substr($afterFrom, $toPos + 4));
                        }
                        break; // Found the most recent transmission data
                    }
                }
            }
        }
    }
    
    // If no recent transmission found, return null
    if ($currentCallsign === null) {
        return null;
    }
    
    // Now check if there's a transmission end marker after the most recent TX data
    // by looking forward from the most recent TX index
    $hasEndedAfterMostRecentData = false;
    for ($i = $mostRecentTXIndex + 1; $i < count($logLines); $i++) {
        $logLine = $logLines[$i];
        if (isTransmissionEndLine($logLine)) {
            $hasEndedAfterMostRecentData = true;
            break;
        }
    }
    
    // If there's an end marker after the most recent data, transmission has ended
    if ($hasEndedAfterMostRecentData) {
        return null;
    }
    
    // Now find when this callsign started transmitting to calculate accurate duration
    // Go backwards from the most recent TX to find the first TX data from this callsign
    $transmissionStartUnix = $mostRecentTXTime;
    $transmissionStartStamp = $mostRecentTXStamp;
    
    for ($i = $mostRecentTXIndex - 1; $i >= 0; $i--) {
        $logLine = $logLines[$i];
        
        // If we hit an end marker, the transmission started after this
        if (isTransmissionEndLine($logLine)) {
            break;
        }
        
        // Skip noise
        if (isNoiseLogLine($logLine)) {
            continue;
        }
        
        // Check if this is a TX data line from the same callsign
        if (strpos($logLine, "Transmission from") !== false && 
            strpos($logLine, " at ") !== false && 
            strpos($logLine, " to ") !== false) {
            
            $fromPos = strpos($logLine, "Transmission from ");
            if ($fromPos !== false) {
                $afterFrom = substr($logLine, $fromPos + 18);
                $atPos = strpos($afterFrom, " at ");
                
                if ($atPos !== false) {
                    $callsign = trim(substr($afterFrom, 0, $atPos));
                    
                    if ($callsign === $currentCallsign) {
                        // Same callsign - this is part of the same transmission
                        $timestamp = substr($logLine, 3, 19);
                        $startUnix = logStampToUnix($timestamp);
                        if ($startUnix !== false) {
                            $transmissionStartUnix = $startUnix;
                            $transmissionStartStamp = $timestamp;
                        }
                    } else {
                        // Different callsign - the current transmission started after this
                        break;
                    }
                }
            }
        }
    }
    
    // Duration is still from the start of the transmission. The 180 second window is from the latest line.
    $duration = max(0, $now - $transmissionStartUnix);
    
    // Return the active transmission info with accurate duration
    $mostRecentTX = array(
        'timestamp' => convertTimezone($transmissionStartStamp),
        'source' => $currentCallsign,
        'target' => $currentTarget,
        'gateway' => $currentGateway,
        'duration' => $duration
    );
    
    return $mostRecentTX;
}

function getLinkedGateways($logLines) {
    // Parse log format:
    // M: 2016-06-24 11:11:41.787 Currently linked repeaters:
    // M: 2016-06-24 11:11:41.787     CALLSIGN: 217.82.212.214:42000 2/60
    
    $gateways = Array();
    for ($i = count($logLines) - 1; $i >= 0; $i--) {
        $logLine = $logLines[$i];
        
        if (strpos($logLine, "Starting P25Reflector")) {
            return $gateways;
        }
        if (strpos($logLine, "No repeaters linked")) {
            return $gateways;
        }
        if (strpos($logLine, "Currently linked repeaters") !== false) {
            for ($j = $i + 1; $j < count($logLines); $j++) {
                $peerLine = $logLines[$j];
                if (!startsWith(substr($peerLine, 27), "   ")) {
                    break;
                }
                addUniqueLinkedPeer($gateways, parseLinkedPeerLine($peerLine));
            }
            return $gateways;
        }
    }
    return $gateways;
}

function getSystemInfo() {
    $uptimeData = file_get_contents('/proc/uptime');
    $uptime = explode(" ", $uptimeData);
    
    $load = sys_getloadavg();
    
    $temperature = 0;
    if (file_exists('/sys/class/thermal/thermal_zone0/temp')) {
        $temperature = round(file_get_contents('/sys/class/thermal/thermal_zone0/temp') / 1000, 1);
    }
    
    return array(
        'uptime' => format_time($uptime[0]),
        'load' => $load,
        'temperature' => $temperature
    );
}

function getDiskInfo() {
    $total = disk_total_space("/");
    $free = disk_free_space("/");
    $used = $total - $free;
    $percentUsed = round(($used / $total) * 100, 1);
    
    return array(
        'total' => round($total / 1024 / 1024 / 1024, 2),
        'used' => round($used / 1024 / 1024 / 1024, 2),
        'free' => round($free / 1024 / 1024 / 1024, 2),
        'percent' => $percentUsed
    );
}

/**
 * Get supported logo file formats
 * @return array List of supported file extensions
 */
function getSupportedLogoFormats() {
    return ['png', 'jpg', 'jpeg', 'bmp', 'webp', 'gif', 'svg'];
}

/**
 * Get display string of supported logo formats for UI
 * @return string Formatted string like "PNG, JPEG, BMP, WEBP, GIF, SVG"
 */
function getLogoFormatsDisplay() {
    $formats = getSupportedLogoFormats();
    $displayFormats = array_map(function($ext) {
        // Display 'jpg' as 'JPEG' for clarity
        return ($ext === 'jpg') ? 'JPEG' : strtoupper($ext);
    }, $formats);
    // Remove duplicates (jpg and jpeg both shown as JPEG)
    return implode(', ', array_unique($displayFormats));
}

/** Callsign stored in JSON. Masked while GDPR is on. */
function callsignForApi($callsign) {
    $c = (string)$callsign;
    if (defined("GDPR") && GDPR) {
        return substr($c, 0, 3) . "***";
    }
    return $c;
}

/** Undo one HTML encode from an older setup save, then the page escapes for output. */
function plainConfigText($value) {
    return html_entity_decode((string)$value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/** Escaped callsign for HTML, including the slashed-zero form. */
function formatCallsignForDisplay($callsign) {
    return htmlspecialchars(str_replace("0", "Ø", callsignForApi($callsign)), ENT_QUOTES, 'UTF-8');
}

/** QRZ URL, or null while GDPR is on or QRZ links are disabled. */
function getQrzLink($callsign) {
    if (defined("SHOWQRZ") && SHOWQRZ && !(defined("GDPR") && GDPR)
        && $callsign !== "??????????" && !is_numeric($callsign)) {
        return 'https://qrz.com/db/' . rawurlencode($callsign);
    }
    return null;
}

function formatDuration($seconds) {
    $seconds = max(0, (int)$seconds);
    return intdiv($seconds, 60) . ':' . str_pad((string)($seconds % 60), 2, '0', STR_PAD_LEFT);
}

/** True when this linked gateway is carrying the current transmission. */
function gatewayIsOnAir($callsign, $txGateway) {
    return $txGateway !== null && $txGateway !== '' && (string)$callsign === (string)$txGateway;
}

function txStatusPayload($currentlyTXing) {
    if ($currentlyTXing === null) {
        return null;
    }
    $status = array(
        'is_transmitting' => true,
        'timestamp' => htmlspecialchars($currentlyTXing['timestamp'], ENT_QUOTES, 'UTF-8'),
        'source' => callsignForApi($currentlyTXing['source']),
        'target' => htmlspecialchars($currentlyTXing['target'], ENT_QUOTES, 'UTF-8'),
        'gateway' => callsignForApi($currentlyTXing['gateway']),
        'duration' => (int)$currentlyTXing['duration'],
        'source_display' => formatCallsignForDisplay($currentlyTXing['source']),
        'gateway_display' => formatCallsignForDisplay($currentlyTXing['gateway'])
    );
    $qrz = getQrzLink($currentlyTXing['source']);
    if ($qrz !== null) {
        $status['qrz_link'] = $qrz;
    }
    return $status;
}

function gatewayPayload($gateway, $txGateway) {
    $onAir = gatewayIsOnAir($gateway['callsign'], $txGateway);
    return array(
        'timestamp' => htmlspecialchars(convertTimezone($gateway['timestamp']), ENT_QUOTES, 'UTF-8'),
        'callsign' => callsignForApi($gateway['callsign']),
        'callsign_display' => linkedCallsignDisplay($gateway['callsign'], $onAir),
        'on_air' => $onAir
    );
}

/** Escaped callsign plus the ON AIR mark. The badge HTML is static. */
function linkedCallsignDisplay($callsign, $onAir) {
    $html = formatCallsignForDisplay($callsign);
    if ($onAir) {
        $html = '<span class="inline-block w-2 h-2 bg-red-500 rounded-full mr-2 animate-pulse"></span>'
            . $html
            . ' <span class="ml-2 px-2 py-0.5 rounded bg-red-500/20 text-red-300 text-xs">ON AIR</span>';
    }
    return $html;
}

/**
 * Get logo path - checks for local logo files first, then falls back to LOGO constant
 * Supports jpg, jpeg, png, bmp, webp, gif, svg formats
 * @return string|false Logo path/URL or false if no logo configured
 */
function getLogoPath() {
    // Check if LOGO constant is defined and is a URL (starts with http:// or https://)
    if (defined("LOGO") && !empty(LOGO)) {
        // If it's a URL, return it directly
        if (preg_match('/^https?:\/\//i', LOGO)) {
            return LOGO;
        }
        // If it's a relative path and the file exists, return it
        if (file_exists(LOGO)) {
            return LOGO;
        }
    }
    
    // Check for local logo files in img/ directory (case-insensitive)
    $supportedFormats = getSupportedLogoFormats();
    
    // Scan the img directory for logo files
    if (is_dir('img') && is_readable('img')) {
        $files = scandir('img');
        // Check if scandir failed or returned false
        if ($files === false) {
            return false;
        }
        
        foreach ($files as $file) {
            // Skip directory entries
            if ($file === '.' || $file === '..') {
                continue;
            }
            
            // Check if filename (without extension) is "logo" (case-insensitive)
            $pathInfo = pathinfo($file);
            if (isset($pathInfo['extension']) && isset($pathInfo['filename'])) {
                $filenameLower = strtolower($pathInfo['filename']);
                $extensionLower = strtolower($pathInfo['extension']);
                
                if ($filenameLower === 'logo' && in_array($extensionLower, $supportedFormats)) {
                    return 'img/' . $file;
                }
            }
        }
    }
    
    // No logo found
    return false;
}
?>
