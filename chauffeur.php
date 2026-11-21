<?php
/**
 * Controller: Executive Chauffeur Drive
 * Route: /chauffeur.php
 */

session_start();
$quote = null;
$tab = $_GET['tab'] ?? 'airport';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'calculate_quote') {
        $tab = $_POST['tab'] ?? 'airport';
        $pax = (int)($_POST['pax'] ?? 2);
        
        $pickup = $_POST['airport'] ?? ($_POST['pickup'] ?? 'London');
        if (!empty($_POST['terminal'])) {
            $pickup .= ' (' . $_POST['terminal'] . ')';
        }
        $dropoff = $_POST['dropoff'] ?? 'Central London';
        $schedule = ($_POST['date'] ?? date('Y-m-d')) . ' at ' . ($_POST['time'] ?? '12:00');

        $baseFare = 80.00;
        if ($tab === 'hotel') $baseFare = 65.00;
        if ($tab === 'daily') $baseFare = 280.00;

        $vehicleType = ($pax > 4) ? 'Executive MPV (5-7 Pax)' : 'Executive Saloon (1-4 Pax)';
        if ($pax > 4) $baseFare += 30.00;
        if (!empty($_POST['meet_greet'])) $baseFare += 15.00;

        $serviceTitles = [
            'airport' => 'Airport Meet & Greet Chauffeur',
            'hotel' => 'Hotel Executive Transfer (' . ($_POST['hotel_name'] ?? 'London') . ')',
            'daily' => 'Daily Chauffeur Hire (8h Block)'
        ];

        $quote = [
            'serviceTitle' => $serviceTitles[$tab] ?? 'Chauffeur Executive Service',
            'pickup' => $pickup,
            'dropoff' => $dropoff,
            'pax' => $pax,
            'schedule' => $schedule,
            'vehicleType' => $vehicleType,
            'netFare' => $baseFare * 0.85 // 15% online advance discount
        ];
    } elseif ($action === 'confirm_booking') {
        $ref = 'LDN-' . strtoupper(substr(uniqid(), -5));
        if (!isset($_SESSION['bookings'])) {
            $_SESSION['bookings'] = [];
        }
        array_unshift($_SESSION['bookings'], [
            'ref' => $ref,
            'type' => 'Executive Chauffeur Drive',
            'serviceTitle' => $_POST['service_title'] ?? 'Chauffeur Drive',
            'pickup' => $_POST['pickup'] ?? 'London',
            'dropoff' => $_POST['dropoff'] ?? 'Central London',
            'schedule' => $_POST['schedule'] ?? 'Immediate',
            'vehicleType' => $_POST['vehicle_type'] ?? 'Executive Saloon',
            'driverName' => 'Mr. David Miller',
            'driverVehicle' => $_POST['vehicle_type'] ?? 'Executive Saloon',
            'totalPayable' => (float)($_POST['net_fare'] ?? 80.00),
            'status' => 'CONFIRMED',
            'statusLabel' => 'Confirmed & Chauffeur Allocated',
            'createdAt' => date('d/m/Y H:i')
        ]);
        header('Location: activities.php?success=1&ref=' . $ref);
        exit;
    }
}

include __DIR__ . '/templates/chauffeur.html.php';
