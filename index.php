<?php
/**
 * P25Reflector-Dashboard2 by M0VUB Aka ShaYmez - Main Dashboard
 * Responsive dashboard for P25Reflector
 * Copyright (C) 2025-2026  Shane Daley, M0VUB Aka. ShaYmez
 */

$time = microtime();
$time = explode(' ', $time);
$time = $time[1] + $time[0];
$start = $time;

// Check if config exists
if (!file_exists("config/config.php")) {
    header("Location: setup.php");
    exit();
}

// Load configuration and includes
include "config/config.php";
include "include/tools.php";
include "include/functions.php";
include "include/seo.php";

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
$sysInfo = getSystemInfo();
$diskInfo = getDiskInfo();

// Version info
define("VERSION", "2.0.4");
$name = plainConfigText(defined("DASHBOARD_NAME") ? DASHBOARD_NAME : "P25 Reflector Dashboard");
$tagline = plainConfigText(defined("DASHBOARD_TAGLINE") ? DASHBOARD_TAGLINE : "Modern Dashboard for Amateur Radio");
$infoName = getConfigItem("Info", "Name", $configs);
$pageTitle = $name . (!empty($infoName) ? " - ".$infoName : " - P25");
$description = $name . (!empty($tagline) ? " — ".$tagline : "") . ". Live P25Reflector dashboard for amateur radio: linked gateways, last heard activity, and host system status.";
$lastHeardFirst = defined("LAST_HEARD_FIRST") && LAST_HEARD_FIRST;
$showSystemInfo = !defined("SHOW_SYSTEM_INFO") || SHOW_SYSTEM_INFO;
$refreshSeconds = defined("LIVE_REFRESH_SECONDS") ? (float)LIVE_REFRESH_SECONDS : 2;
if ($refreshSeconds < 1) {
    $refreshSeconds = 1;
}
$txGateway = ($currentlyTXing !== null) ? $currentlyTXing['gateway'] : null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="expires" content="0">
    <title><?php echo htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8'); ?></title>
    <?php renderSeoHead($pageTitle, $description, $name); ?>
    <link rel="stylesheet" href="assets/css/output.css">
</head>
<body>
    <!-- Animated Background -->
    <div class="fixed inset-0 -z-10 overflow-hidden">
        <div class="absolute inset-0 bg-gradient-to-br from-slate-900 via-blue-900 to-slate-900"></div>
        <div class="absolute top-0 left-0 w-full h-full opacity-20">
            <div class="absolute top-20 left-20 w-96 h-96 bg-blue-500 rounded-full filter blur-3xl animate-pulse"></div>
            <div class="absolute bottom-20 right-20 w-96 h-96 bg-purple-500 rounded-full filter blur-3xl animate-pulse" style="animation-delay: 1s;"></div>
        </div>
    </div>

    <div class="container mx-auto px-4 py-8">
        <?php checkSetup(); ?>

        <!-- Header -->
        <div class="card-glossy p-6 mb-8">
            <div class="flex flex-col lg:flex-row items-center justify-between">
                <div class="flex-1">
                    <h1 class="text-4xl font-bold mb-2 bg-clip-text text-transparent bg-gradient-to-r from-blue-200 to-purple-200">
                        <?php echo htmlspecialchars($name, ENT_QUOTES, 'UTF-8'); ?>
                    </h1>
                    <p class="text-lg text-white/80">
                        <?php echo htmlspecialchars($tagline, ENT_QUOTES, 'UTF-8'); ?>
                    </p>
                    <div class="mt-4 flex flex-wrap gap-4 text-sm">
                        <div class="flex items-center">
                            <svg class="w-5 h-5 mr-2 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                            </svg>
                            <span>Reflector: <strong><?php echo htmlspecialchars(getConfigItem("Info", "Name", $configs), ENT_QUOTES, 'UTF-8'); ?></strong></span>
                        </div>
                        <div class="flex items-center">
                            <svg class="w-5 h-5 mr-2 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z"></path>
                            </svg>
                            <span>TG: <strong>#<?php echo htmlspecialchars(getConfigItem("Info", "Id", $configs), ENT_QUOTES, 'UTF-8'); ?></strong></span>
                        </div>
                        <div class="flex items-center">
                            <svg class="w-5 h-5 mr-2 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"></path>
                            </svg>
                            <span><?php echo htmlspecialchars(getConfigItem("Info", "Description", $configs), ENT_QUOTES, 'UTF-8'); ?></span>
                        </div>
                    </div>
                </div>
                <?php 
                $logoPath = getLogoPath();
                if ($logoPath !== false) { 
                ?>
                <div class="mt-6 lg:mt-0">
                    <img src="<?php echo htmlspecialchars(plainConfigText($logoPath), ENT_QUOTES, 'UTF-8'); ?>" 
                         alt="Logo" 
                         class="max-w-xs h-32 object-contain rounded-xl shadow-glossy">
                </div>
                <?php } ?>
            </div>
        </div>

        <!-- Currently TXing Alert -->
        <?php if ($currentlyTXing !== null) { ?>
        <div id="tx-alert" class="card-glossy p-6 mb-8 border-2 border-red-500/50">
            <div class="flex items-center">
                <div class="bg-red-500/30 p-4 rounded-xl mr-6">
                    <svg class="w-12 h-12 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"></path>
                    </svg>
                </div>
                <div class="flex-1">
                    <div class="flex items-center mb-2">
                        <span class="inline-block w-3 h-3 bg-red-500 rounded-full mr-3 animate-pulse"></span>
                        <h2 class="text-3xl font-bold text-red-400">TRANSMITTING...</h2>
                    </div>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                        <div>
                            <p class="text-white/60 text-sm uppercase tracking-wide">Callsign</p>
                            <p id="tx-callsign" class="text-2xl font-bold text-white mt-1">
                                <?php
                                $txQrz = getQrzLink($currentlyTXing['source']);
                                if ($txQrz !== null) {
                                    echo '<a target="_blank" href="'.htmlspecialchars($txQrz, ENT_QUOTES, 'UTF-8').'" class="text-blue-300 hover:text-blue-200 underline">'.formatCallsignForDisplay($currentlyTXing['source']).'</a>';
                                } else {
                                    echo formatCallsignForDisplay($currentlyTXing['source']);
                                }
                                ?>
                            </p>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm uppercase tracking-wide">Target</p>
                            <p id="tx-target" class="text-2xl font-bold text-white mt-1"><?php echo htmlspecialchars($currentlyTXing['target'], ENT_QUOTES, 'UTF-8'); ?></p>
                        </div>
                        <div>
                            <p class="text-white/60 text-sm uppercase tracking-wide">Via Gateway</p>
                            <p id="tx-gateway" class="text-2xl font-bold text-white mt-1"><?php echo formatCallsignForDisplay($currentlyTXing['gateway']); ?></p>
                        </div>
                    </div>
                    <p class="text-sm text-red-300 mt-4">On air <span class="tx-dur" data-sec="<?php echo (int)$currentlyTXing['duration']; ?>" data-at="<?php echo (int)round(microtime(true) * 1000); ?>"><?php echo formatDuration($currentlyTXing['duration']); ?></span></p>
                </div>
            </div>
        </div>
        <?php } ?>

        <!-- System Stats Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Connected Gateways -->
            <div class="card-glossy p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white/60 text-sm font-semibold uppercase tracking-wide">Connected</p>
                        <p id="gateway-count" class="text-4xl font-bold mt-2"><?php echo count($gateways); ?></p>
                        <p class="text-sm text-white/80 mt-1">Gateways</p>
                    </div>
                    <div class="bg-blue-500/20 p-4 rounded-xl">
                        <svg class="w-10 h-10 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- CPU Load -->
            <div class="card-glossy p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white/60 text-sm font-semibold uppercase tracking-wide">CPU Load</p>
                        <p class="text-4xl font-bold mt-2"><?php echo number_format($sysInfo['load'][0], 2); ?></p>
                        <p class="text-sm text-white/80 mt-1">Average (1m)</p>
                    </div>
                    <div class="bg-green-500/20 p-4 rounded-xl">
                        <svg class="w-10 h-10 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Temperature -->
            <div class="card-glossy p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white/60 text-sm font-semibold uppercase tracking-wide">Temperature</p>
                        <p class="text-4xl font-bold mt-2 <?php echo (defined('TEMPERATUREALERT') && $sysInfo['temperature'] > TEMPERATUREHIGHLEVEL) ? 'text-red-500' : ''; ?>"><?php echo $sysInfo['temperature']; ?>°C</p>
                        <p class="text-sm text-white/80 mt-1">CPU Temp</p>
                    </div>
                    <div class="bg-orange-500/20 p-4 rounded-xl">
                        <svg class="w-10 h-10 text-orange-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                        </svg>
                    </div>
                </div>
            </div>

            <!-- Disk Usage -->
            <div class="card-glossy p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-white/60 text-sm font-semibold uppercase tracking-wide">Disk Usage</p>
                        <p class="text-4xl font-bold mt-2"><?php echo $diskInfo['percent']; ?>%</p>
                        <p class="text-sm text-white/80 mt-1"><?php echo $diskInfo['used']; ?> / <?php echo $diskInfo['total']; ?> GB</p>
                    </div>
                    <div class="bg-purple-500/20 p-4 rounded-xl">
                        <svg class="w-10 h-10 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4"></path>
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <?php ob_start(); ?>
        <!-- Main Content Grid -->
        <div class="grid grid-cols-1 <?php echo $showSystemInfo ? 'lg:grid-cols-2' : ''; ?> gap-8 mb-8">
            <!-- Connected Gateways -->
            <div class="card-glossy p-6">
                <h2 class="text-2xl font-bold mb-6 flex items-center">
                    <svg class="w-6 h-6 mr-3 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"></path>
                    </svg>
                    Connected Gateways
                </h2>
                <div class="overflow-x-auto">
                    <table class="table-glossy">
                        <thead>
                            <tr>
                                <th>Time (<?php echo TIMEZONE;?>)</th>
                                <th>Callsign</th>
                            </tr>
                        </thead>
                        <tbody id="gateways-table-body">
                            <?php
                            if (count($gateways) > 0) {
                                foreach ($gateways as $gateway) {
                                    $onAir = gatewayIsOnAir($gateway['callsign'], $txGateway);
                                    echo '<tr'.($onAir ? ' class="bg-red-500/10"' : '').'>';
                                    echo "<td>".htmlspecialchars(convertTimezone($gateway['timestamp']), ENT_QUOTES, 'UTF-8')."</td>";
                                    echo "<td>".linkedCallsignDisplay($gateway['callsign'], $onAir)."</td>";
                                    echo "</tr>";
                                }
                            } else {
                                echo "<tr><td colspan='2' class='text-center text-white/60'>No gateways connected</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php if ($showSystemInfo) { ?>
            <!-- System Information -->
            <div class="card-glossy p-6">
                <h2 class="text-2xl font-bold mb-6 flex items-center">
                    <svg class="w-6 h-6 mr-3 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 3v2m6-2v2M9 19v2m6-2v2M5 9H3m2 6H3m18-6h-2m2 6h-2M7 19h10a2 2 0 002-2V7a2 2 0 00-2-2H7a2 2 0 00-2 2v10a2 2 0 002 2zM9 9h6v6H9V9z"></path>
                    </svg>
                    System Information
                </h2>
                <div class="space-y-4">
                    <div class="flex justify-between items-center py-3 border-b border-white/10">
                        <span class="text-white/80">System Uptime</span>
                        <span class="font-semibold"><?php echo $sysInfo['uptime']; ?></span>
                    </div>
                    <div class="flex justify-between items-center py-3 border-b border-white/10">
                        <span class="text-white/80">Load Average (1m)</span>
                        <span class="font-semibold"><?php echo number_format($sysInfo['load'][0], 2); ?></span>
                    </div>
                    <div class="flex justify-between items-center py-3 border-b border-white/10">
                        <span class="text-white/80">Load Average (5m)</span>
                        <span class="font-semibold"><?php echo number_format($sysInfo['load'][1], 2); ?></span>
                    </div>
                    <div class="flex justify-between items-center py-3 border-b border-white/10">
                        <span class="text-white/80">Load Average (15m)</span>
                        <span class="font-semibold"><?php echo number_format($sysInfo['load'][2], 2); ?></span>
                    </div>
                    <div class="flex justify-between items-center py-3 border-b border-white/10">
                        <span class="text-white/80">P25Reflector Version</span>
                        <span class="font-semibold text-sm"><?php echo getP25ReflectorVersion(); ?></span>
                    </div>
                    <div class="flex justify-between items-center py-3">
                        <span class="text-white/80">Dashboard Version</span>
                        <span class="font-semibold"><?php echo VERSION; ?></span>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
        <?php $listsHtml = ob_get_clean(); ?>

        <?php ob_start(); ?>
        <!-- Last Heard List -->
        <div class="card-glossy p-6 mb-8">
            <h2 class="text-2xl font-bold mb-6 flex items-center">
                <svg class="w-6 h-6 mr-3 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"></path>
                </svg>
                Last Heard List
            </h2>
            <div class="overflow-x-auto">
                <table class="table-glossy">
                    <thead>
                        <tr>
                            <th>Time (<?php echo TIMEZONE;?>)</th>
                            <th>Callsign</th>
                            <th>Target</th>
                            <th>Gateway</th>
                        </tr>
                    </thead>
                    <tbody id="last-heard-table-body">
                        <?php
                        $lastHeardShown = array_slice($lastHeard, 0, 20);
                        if (count($lastHeardShown) > 0) {
                            foreach ($lastHeardShown as $heard) {
                                echo "<tr>";
                                echo "<td>".htmlspecialchars($heard[0], ENT_QUOTES, 'UTF-8')."</td>";
                                $heardQrz = getQrzLink($heard[1]);
                                if ($heardQrz !== null) {
                                    echo '<td><a target="_blank" href="'.htmlspecialchars($heardQrz, ENT_QUOTES, 'UTF-8').'" class="text-blue-400 hover:text-blue-300 underline">'.formatCallsignForDisplay($heard[1]).'</a></td>';
                                } else {
                                    echo "<td>".formatCallsignForDisplay($heard[1])."</td>";
                                }
                                echo "<td>".htmlspecialchars($heard[2], ENT_QUOTES, 'UTF-8')."</td>";
                                echo "<td>".formatCallsignForDisplay($heard[3])."</td>";
                                echo "</tr>";
                            }
                        } else {
                            echo "<tr><td colspan='4' class='text-center text-white/60'>No activity recorded</td></tr>";
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
        <?php
        $lastHeardHtml = ob_get_clean();
        echo $lastHeardFirst ? ($lastHeardHtml . $listsHtml) : ($listsHtml . $lastHeardHtml);
        ?>

        <!-- Footer -->
        <div class="card-glossy p-6 text-center">
            <div class="text-sm text-white/80">
                <?php
                $lastReload = new DateTime();
                $lastReload->setTimezone(new DateTimeZone(TIMEZONE));
                echo "P25Reflector-Dashboard2 V".VERSION." | Last Reload ".$lastReload->format('Y-m-d, H:i:s')." (".TIMEZONE.")";
                $time = microtime();
                $time = explode(' ', $time);
                $time = $time[1] + $time[0];
                $finish = $time;
                $total_time = round(($finish - $start), 4);
                echo ' | Page generated in '.$total_time.' seconds';
                ?>
            </div>
            <div class="mt-3">
                <a href="https://github.com/ShaYmez/P25Reflector-Dashboard2" target="_blank" rel="noopener noreferrer" class="text-blue-400 hover:text-blue-300 underline text-sm">
                    Get your own at GitHub
                </a>
            </div>
        </div>
    </div>
    
    <!-- JavaScript for full dashboard live updates -->
    <script>
        // Update dashboard every 5 seconds for fully responsive, real-time updates
        let lastTxState = <?php echo $currentlyTXing !== null ? 'true' : 'false'; ?>;
        const refreshMs = <?php echo (int)round($refreshSeconds * 1000); ?>;
        let refreshTimer = null;
        let refreshInFlight = false;

        function fmtDuration(sec) {
            sec = Math.max(0, sec | 0);
            return Math.floor(sec / 60) + ':' + ('0' + (sec % 60)).slice(-2);
        }

        function qrzHtml(qrz, display, linkClass) {
            if (typeof qrz === 'string' && qrz.indexOf('https://qrz.com/db/') === 0) {
                return '<a target="_blank" href="' + qrz + '" class="' + linkClass + '">' + display + '</a>';
            }
            return display;
        }

        function updateDashboard() {
            if (refreshInFlight) {
                return;
            }
            refreshInFlight = true;
            fetch('api/dashboard_data.php', { cache: 'no-store' })
                .then(response => response.json())
                .then(data => {
                    if (!data.success) {
                        console.error('Dashboard update failed:', data.error);
                        return;
                    }
                    
                    updateTxStatus(data.tx_status);
                    
                    const gatewayCountEl = document.getElementById('gateway-count');
                    if (gatewayCountEl) {
                        gatewayCountEl.textContent = data.gateway_count;
                    }
                    
                    updateGatewaysTable(data.gateways);
                    updateLastHeardTable(data.last_heard);
                })
                .catch(error => {
                    console.error('Error fetching dashboard data:', error);
                })
                .finally(function() {
                    refreshInFlight = false;
                    scheduleUpdate();
                });
        }

        function scheduleUpdate() {
            if (document.hidden) {
                return;
            }
            clearTimeout(refreshTimer);
            refreshTimer = setTimeout(updateDashboard, refreshMs);
        }
        
        function updateTxStatus(txData) {
            let txAlert = document.getElementById('tx-alert');
            
            if (txData && txData.is_transmitting) {
                if (!txAlert) {
                    createTxAlert(txData);
                    txAlert = document.getElementById('tx-alert');
                }
                if (txAlert) {
                    txAlert.style.display = 'block';
                }
                updateTxDisplay(txData);
                lastTxState = true;
            } else {
                if (lastTxState && txAlert) {
                    txAlert.style.display = 'none';
                }
                lastTxState = false;
            }
        }
        
        function createTxAlert(data) {
            // Create TX alert element dynamically if it doesn't exist
            const container = document.querySelector('.container');
            const statsGrid = document.querySelector('.grid.grid-cols-1.md\\:grid-cols-2');
            
            if (!container || !statsGrid) return;
            
            const txAlertHTML = `
                <div id="tx-alert" class="card-glossy p-6 mb-8 border-2 border-red-500/50">
                    <div class="flex items-center">
                        <div class="bg-red-500/30 p-4 rounded-xl mr-6">
                            <svg class="w-12 h-12 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"></path>
                            </svg>
                        </div>
                        <div class="flex-1">
                            <div class="flex items-center mb-2">
                                <span class="inline-block w-3 h-3 bg-red-500 rounded-full mr-3 animate-pulse"></span>
                                <h2 class="text-3xl font-bold text-red-400">TRANSMITTING...</h2>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-4">
                                <div>
                                    <p class="text-white/60 text-sm uppercase tracking-wide">Callsign</p>
                                    <p id="tx-callsign" class="text-2xl font-bold text-white mt-1"></p>
                                </div>
                                <div>
                                    <p class="text-white/60 text-sm uppercase tracking-wide">Target</p>
                                    <p id="tx-target" class="text-2xl font-bold text-white mt-1"></p>
                                </div>
                                <div>
                                    <p class="text-white/60 text-sm uppercase tracking-wide">Via Gateway</p>
                                    <p id="tx-gateway" class="text-2xl font-bold text-white mt-1"></p>
                                </div>
                            </div>
                            <p class="text-sm text-red-300 mt-4">On air <span class="tx-dur" data-sec="0" data-at="0">0:00</span></p>
                        </div>
                    </div>
                </div>
            `;
            
            statsGrid.insertAdjacentHTML('beforebegin', txAlertHTML);
            updateTxDisplay(data);
        }
        
        function updateTxDisplay(data) {
            const callsignEl = document.getElementById('tx-callsign');
            if (callsignEl) {
                callsignEl.innerHTML = qrzHtml(data.qrz_link, data.source_display, 'text-blue-300 hover:text-blue-200 underline');
            }
            
            const targetEl = document.getElementById('tx-target');
            if (targetEl) {
                targetEl.innerHTML = data.target;
            }
            
            const gatewayEl = document.getElementById('tx-gateway');
            if (gatewayEl) {
                gatewayEl.innerHTML = data.gateway_display;
            }

            const dur = document.querySelector('#tx-alert .tx-dur');
            if (dur) {
                syncDuration(dur, parseInt(data.duration, 10) || 0, (data.source || '') + '|' + (data.gateway || ''));
            }
        }

        function shownDuration(el, now) {
            const at = parseInt(el.getAttribute('data-at'), 10);
            const base = parseInt(el.getAttribute('data-sec'), 10) || 0;
            if (!at) return base;
            return base + Math.max(0, Math.floor((now - at) / 1000));
        }

        // Keep the second that is already on screen. A refresh only moves the clock when it is off by more than two seconds, so the counter is not restarted every poll.
        function syncDuration(el, serverSec, key) {
            const now = Date.now();
            const same = el.getAttribute('data-key') === key && el.getAttribute('data-at');
            const shown = shownDuration(el, now);
            if (same && Math.abs(shown - serverSec) <= 2) {
                return;
            }
            el.setAttribute('data-key', key);
            el.setAttribute('data-sec', String(serverSec));
            el.setAttribute('data-at', String(now));
            el.textContent = fmtDuration(serverSec);
        }

        function paintDurations() {
            const now = Date.now();
            document.querySelectorAll('#tx-alert .tx-dur').forEach(function(el) {
                if (!el.getAttribute('data-at')) return;
                const text = fmtDuration(shownDuration(el, now));
                if (el.textContent !== text) el.textContent = text;
            });
        }
        
        function updateGatewaysTable(gateways) {
            const tbody = document.getElementById('gateways-table-body');
            if (!tbody) return;
            
            if (gateways.length === 0) {
                tbody.innerHTML = '<tr><td colspan="2" class="text-center text-white/60">No gateways connected</td></tr>';
                return;
            }
            
            let html = '';
            gateways.forEach(gateway => {
                html += '<tr' + (gateway.on_air ? ' class="bg-red-500/10"' : '') + '>';
                html += '<td>' + gateway.timestamp + '</td>';
                html += '<td>' + gateway.callsign_display + '</td>';
                html += '</tr>';
            });
            tbody.innerHTML = html;
        }
        
        function updateLastHeardTable(lastHeard) {
            const tbody = document.getElementById('last-heard-table-body');
            if (!tbody) return;
            
            if (lastHeard.length === 0) {
                tbody.innerHTML = '<tr><td colspan="4" class="text-center text-white/60">No activity recorded</td></tr>';
                return;
            }
            
            let html = '';
            lastHeard.forEach(heard => {
                html += '<tr>';
                html += '<td>' + heard.time + '</td>';
                
                // Callsign with optional QRZ link
                html += '<td>' + qrzHtml(heard.qrz_link, heard.callsign_display, 'text-blue-400 hover:text-blue-300 underline') + '</td>';
                
                html += '<td>' + heard.target + '</td>';
                html += '<td>' + heard.gateway_display + '</td>';
                html += '</tr>';
            });
            tbody.innerHTML = html;
        }
        
        document.querySelectorAll('#tx-alert .tx-dur').forEach(function(el) {
            el.setAttribute('data-at', String(Date.now()));
        });
        setInterval(paintDurations, 200);

        document.addEventListener('visibilitychange', function() {
            if (document.hidden) {
                clearTimeout(refreshTimer);
                return;
            }
            clearTimeout(refreshTimer);
            updateDashboard();
        });

        scheduleUpdate();
    </script>
</body>
</html>
