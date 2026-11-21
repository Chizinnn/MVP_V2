<?php
/**
 * Controller: The Suite Checkout & Booking Workflow
 * Route: /booking.php
 * Handles: Step 1 (Choose Vehicle), Step 2 (Driver & Licence), Step 3 (Payment)
 */

session_start();

// Handle Final Payment Submission (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'process_payment') {
    $vehName = $_POST['veh_name'] ?? 'Executive Saloon';
    $pickup = $_POST['pickup'] ?? 'London Heathrow Airport';
    $totalAmount = (float)($_POST['total_amount'] ?? 40.80);
    $ref = 'PHC-' . strtoupper(substr(uniqid(), -5));

    if (!isset($_SESSION['bookings'])) {
        $_SESSION['bookings'] = [];
    }

    array_unshift($_SESSION['bookings'], [
        'ref' => $ref,
        'type' => 'Self-Drive Car Rental',
        'serviceTitle' => 'Self-Drive Vehicle (' . $vehName . ')',
        'pickup' => $pickup,
        'dropoff' => 'Same Station',
        'schedule' => date('d/m/Y') . ' at 14:00',
        'vehicleType' => $vehName,
        'driverName' => 'Lead Driver (DVLA Verified)',
        'driverVehicle' => $vehName . ' (LD26 ECV)',
        'totalPayable' => $totalAmount * 0.85 * 1.20,
        'status' => 'CONFIRMED',
        'statusLabel' => 'Confirmed & Allocated',
        'createdAt' => date('d/m/Y H:i')
    ]);

    header('Location: activities.php?success=1&ref=' . $ref);
    exit;
}

// Render Template View
include __DIR__ . '/templates/booking.html.php';
