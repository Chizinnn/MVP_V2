<?php
/**
 * Controller: Main Portal (Self-Drive Rental & Chauffeur Drive)
 * Route: /hero-ev.php (and /index.php)
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$activeService = $_GET['service'] ?? 'self_drive';
if (!in_array($activeService, ['self_drive', 'chauffeur'], true)) {
    $activeService = 'self_drive';
}

$chauffeurTab = $_GET['tab'] ?? 'airport';
if (!in_array($chauffeurTab, ['airport', 'hotel', 'daily', 'long_journey'], true)) {
    $chauffeurTab = 'airport';
}

include __DIR__ . '/templates/hero-ev.html.php';
