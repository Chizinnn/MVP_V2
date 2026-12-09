<?php
/**
 * Controller: 3-step booking flow for Self-Drive and Chauffeur Drive.
 * Route: /booking.php
 */

session_start();

require_once __DIR__ . '/includes/vehicles.php';
require_once __DIR__ . '/includes/DataConnection.php';
require_once __DIR__ . '/includes/DataFunction.php';
require_once __DIR__ . '/includes/AdminFunction.php';
require_once __DIR__ . '/includes/Mailer.php';

if ((int)($_GET['step'] ?? 1) >= 2 || $_SERVER['REQUEST_METHOD'] === 'POST') {
    sendNoCacheHeaders();
}

$pdo = getDbConnection();
$dbVehicles = getVehiclesFromDb($pdo, 'all');
if (!empty($dbVehicles)) {
    $vehicles = $dbVehicles;
}
$existingBookings = getBookingsForAvailability($pdo);
$supportedLocations = getSupportedLocations($pdo);

// Close Call Centre session and return to Call Centre Desk if the acting customer was deleted.
if (!empty($_SESSION['staff']) && !refreshActingCustomer($pdo)) {
    header('Location: call-centre.php');
    exit;
}

// [US-11b AC2] [US-12b AC1/AC4] Identify booking channel: Online (15% discount) vs. Call Centre (Standard Gross Tariff).
$isStaffLoggedIn = !empty($_SESSION['staff']) && ($_SESSION['staff']['role'] ?? '') === 'staff';
$isCallCentreMode = $isStaffLoggedIn && !empty($_SESSION['acting_customer']);
$activeBookingUser = $isCallCentreMode ? $_SESSION['acting_customer'] : ($_SESSION['user'] ?? null);
$applyOnlineDiscount = isEligibleForFirstOnlineBookingDiscount($pdo, $activeBookingUser, $isCallCentreMode);

// [US-24b AC6] Customers created via Call Centre must change their default password before self-booking.
if (!$isCallCentreMode && !empty($_SESSION['user']['must_change_password'])) {
    header('Location: login.php?mode=change_password&redirect=' . urlencode('booking.php?' . http_build_query($_GET)));
    exit;
}

// ========================================================
// STEP 3 PAYMENT & CONFIRMATION SUBMISSION (POST)
// [US-17a AC1] [US-17b AC1] [US-12b AC5] Process online payment or confirm Call Centre booking
// ========================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'process_payment') {
    $service = ($_POST['service'] ?? 'self_drive') === 'chauffeur' ? 'chauffeur' : 'self_drive';
    $chauffeurType = trim($_POST['chauffeur_type'] ?? 'airport');

    // Security guard: require signed-in customer (or staff with selected customer), complete profile, and age >= 17 for Self-Drive.
    if ($isStaffLoggedIn && empty($_SESSION['acting_customer'])) {
        header('Location: call-centre.php');
        exit;
    }
    if (empty($activeBookingUser)) {
        header('Location: login.php?redirect=' . urlencode('booking.php?step=1'));
        exit;
    }
    if (!$isCallCentreMode && (int)($activeBookingUser['is_active'] ?? 1) !== 1) {
        header('Location: login.php?mode=activate_sent&redirect=' . urlencode('booking.php?step=1'));
        exit;
    }
    if (!$isCallCentreMode && !isUserProfileComplete($activeBookingUser)) {
        header('Location: login.php?mode=profile&redirect=' . urlencode('booking.php?step=1'));
        exit;
    }
    if (!canProceedToSelfDrivePayment($activeBookingUser, $service)) {
        header('Location: booking.php?step=2&service=' . urlencode($service) . '&car_id=' . urlencode(trim($_POST['car_id'] ?? '')));
        exit;
    }

    $carId = trim($_POST['car_id'] ?? '');
    $selectedVehicle = findVehicleWithDriverById($pdo, $carId);
    if (!$selectedVehicle) {
        $selectedVehicle = findVehicleById($vehicles, $carId);
    }

    // Reject unknown vehicles or unsupported service types (never trust client-submitted pricing).
    if (!$selectedVehicle || !vehicleSupportsService($selectedVehicle, $service)) {
        header('Location: booking.php?' . http_build_query([
            'step' => 1,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'pickup_date' => trim($_POST['pickup_date'] ?? ''),
            'pickup_time' => trim($_POST['pickup_time'] ?? ''),
            'return_date' => trim($_POST['return_date'] ?? ''),
            'return_time' => trim($_POST['return_time'] ?? ''),
            'unavailable' => 1,
        ]));
        exit;
    }
    $vehName = $selectedVehicle['name'];

    // [US-10 AC3/AC5] Re-validate required journey fields and supported service area server-side.
    // On failure, redirect to GET Step 3 which bounces back to Step 2 with validation errors.
    $journeyFields = [
        'pickup' => trim($_POST['pickup'] ?? ''),
        'return_location' => trim($_POST['return_location'] ?? ''),
        'airport' => trim($_POST['airport'] ?? ''),
        'terminal' => trim($_POST['terminal'] ?? ''),
        'gate' => trim($_POST['gate'] ?? ''),
        'hotel_name' => trim($_POST['hotel_name'] ?? ''),
        'meet_greet' => !empty($_POST['meet_greet']) && $service === 'chauffeur' && $chauffeurType === 'airport',
        'meet_greet_name' => trim($_POST['meet_greet_name'] ?? ''),
    ];
    $locPickupInput = ($service === 'chauffeur' && $chauffeurType === 'airport') ? $journeyFields['airport'] : $journeyFields['pickup'];
    $locValidation = hasRequiredJourneyFields($service, $chauffeurType, $journeyFields)
        ? validateBookingLocations($pdo, $service, $chauffeurType, $locPickupInput, $journeyFields['return_location'])
        : ['valid' => false];
    if (!$locValidation['valid']) {
        $backParams = array_merge($journeyFields, [
            'step' => 3,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'car_id' => $carId,
            'pickup_date' => trim($_POST['pickup_date'] ?? ''),
            'pickup_time' => trim($_POST['pickup_time'] ?? ''),
            'return_date' => trim($_POST['return_date'] ?? ''),
            'return_time' => trim($_POST['return_time'] ?? ''),
            'trip_type' => trim($_POST['trip_type'] ?? 'one_way'),
        ]);
        if (empty($backParams['meet_greet'])) {
            unset($backParams['meet_greet'], $backParams['meet_greet_name']);
        } else {
            $backParams['meet_greet'] = 1;
        }
        header('Location: booking.php?' . http_build_query($backParams));
        exit;
    }

    // Resolve canonical pick-up and drop-off labels from the locations directory rather than raw client input.
    $pickup = $locValidation['pickupLabel'];
    $returnLocation = $locValidation['dropoffLabel'];
    if ($service === 'chauffeur' && $chauffeurType === 'airport') {
        $airport = $journeyFields['airport'];
        $terminal = $journeyFields['terminal'];
        $pickup = $terminal !== '' ? ($airport . ' (' . $terminal . ')') : $airport;
    }

    $pickupDate = trim($_POST['pickup_date'] ?? date('Y-m-d'));
    $pickupTime = trim($_POST['pickup_time'] ?? '13:00');
    $returnDate = trim($_POST['return_date'] ?? date('Y-m-d', strtotime('+1 day')));
    $returnTime = trim($_POST['return_time'] ?? '10:00');
    // [US-09b AC2/AC3] Cap child seats at 2; Meet & Greet is restricted to Chauffeur Airport and requires a sign name.
    $childSeatQty = max(0, min(2, (int)($_POST['addon_child_seat'] ?? 0)));
    $extraDriver = ($service === 'self_drive') && !empty($_POST['addon_extra_driver']);
    // [US-12b AC2/AC3] Call Centre staff must enter a passenger count within vehicle seat capacity.
    $passengers = max(0, (int)($_POST['passengers'] ?? 0));
    $passengerError = $isCallCentreMode ? getPassengerCountError($passengers, $selectedVehicle) : '';
    if ($passengerError !== '') {
        // Bounce through GET Step 3 to return to Step 2 with the validation message.
        header('Location: booking.php?' . http_build_query(array_merge($journeyFields, [
            'step' => 3,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'car_id' => $carId,
            'pickup_date' => $pickupDate,
            'pickup_time' => $pickupTime,
            'return_date' => $returnDate,
            'return_time' => $returnTime,
            'trip_type' => trim($_POST['trip_type'] ?? 'one_way'),
            'passengers' => $passengers,
            'meet_greet' => $journeyFields['meet_greet'] ? 1 : null,
        ])));
        exit;
    }
    $meetGreet = ($service === 'chauffeur' && $chauffeurType === 'airport' && !empty($_POST['meet_greet']));
    $meetGreetName = $meetGreet ? trim($_POST['meet_greet_name'] ?? '') : '';
    if ($meetGreet && $meetGreetName === '') {
        header('Location: booking.php?' . http_build_query([
            'step' => 2,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'car_id' => $carId,
            'pickup_date' => $pickupDate,
            'pickup_time' => $pickupTime,
            'return_date' => $returnDate,
            'return_time' => $returnTime,
            'airport' => trim($_POST['airport'] ?? ''),
            'terminal' => trim($_POST['terminal'] ?? ''),
            'gate' => trim($_POST['gate'] ?? ''),
            'return_location' => trim($_POST['return_location'] ?? ''),
            'meet_greet' => 1,
        ]));
        exit;
    }

    $extraOptions = [
        'service' => $service,
        'meet_greet' => $meetGreet,
        'meet_greet_name' => $meetGreetName,
        'round_trip' => ($service === 'chauffeur' && $chauffeurType === 'long_journey' && ($_POST['trip_type'] ?? 'one_way') === 'round_trip'),
    ];

    $schedule = parseRentalSchedule($pickupDate, $pickupTime, $returnDate, $returnTime);
    if (!$schedule['valid']) {
        header('Location: booking.php?step=1&service=' . urlencode($service) . '&pickup_date=' . urlencode($pickupDate) . '&pickup_time=' . urlencode($pickupTime) . '&return_date=' . urlencode($returnDate) . '&return_time=' . urlencode($returnTime));
        exit;
    }
    $rentalHours = (float)$schedule['hours'];

    // [US-11b AC1/AC2/AC4/AC5] Recompute fare, 15% online discount (0% for Call Centre), and 20% VAT server-side.
    $pricing = calculateRentalPrice($selectedVehicle, $rentalHours, $childSeatQty, $extraDriver, $applyOnlineDiscount, $extraOptions);
    $totalPayable = $pricing['totalPayable'];
    $addonItems = $pricing['addonItems'] ?? [];

    $driverFullName = trim($activeBookingUser['full_name'] ?? 'Lead Driver');
    $userId = (int)($activeBookingUser['id'] ?? 0);
    $userEmail = trim($activeBookingUser['email'] ?? '');
    $refPrefix = ($service === 'chauffeur') ? 'LDN-' : 'PHC-';
    $ref = $refPrefix . strtoupper(substr(uniqid(), -5));

    $serviceLabel = getServiceLabel($service, $chauffeurType);
    $bookingType = ($service === 'chauffeur') ? 'Executive Chauffeur Drive' : 'Self-Drive Car Rental';
    // $paymentOutcome: 'success' | 'fail' (card declined) | 'cancel' (cancelled in PayPal modal)
    $cardCheck = null;
    if ($isCallCentreMode) {
        // [US-12b AC4] Call Centre bookings always use Pay at Pickup (no card selection).
        $paymentMethodKey = 'pay_at_pickup';
        $paymentMethod = 'Pay at Pickup';
        $paymentOutcome = 'success';
    } else {
        $paymentMethodKey = ($_POST['payment_method'] ?? 'card') === 'paypal' ? 'paypal' : 'card';
        $rawOutcome = (string)($_POST['payment_outcome'] ?? 'success');

        if ($paymentMethodKey === 'paypal') {
            $paymentMethod = 'PayPal (' . $userEmail . ')';
            // [US-17b AC3] Charge only when the customer approves in PayPal; Cancel leaves funds untouched.
            if ($rawOutcome === 'cancel' || ($_POST['paypal_authorised'] ?? '') !== '1') {
                $paymentOutcome = 'cancel';
            } else {
                $paymentOutcome = $rawOutcome === 'fail' ? 'fail' : 'success';
            }
        } else {
            // [US-17a AC2] Validate card number (VISA/Mastercard/Amex), expiry, and CVV before charging.
            $cardCheck = validateCardPayment($_POST['card_number'] ?? '', $_POST['card_expiry'] ?? '', $_POST['card_cvv'] ?? '');
            $paymentMethod = $cardCheck['brandLabel'] . ' •••• ' . $cardCheck['last4'];
            $paymentOutcome = $rawOutcome === 'fail' ? 'fail' : 'success';

            // Demo declined card (4000 0000 0000 0002) and fail@ecar.co.uk trigger bank decline
            // to demonstrate the 10-minute payment hold and PayPal retry flow.
            if ($cardCheck['testDecline'] || strtolower($userEmail) === 'fail@ecar.co.uk') {
                $paymentOutcome = 'fail';
            }
        }
    }
    $failReason = $paymentOutcome === 'cancel' ? 'cancelled' : 'declined';

    $targetCarId = $selectedVehicle['id'];
    $pickupAtStr = $schedule['valid'] ? $schedule['pickupStr'] : ($pickupDate . ' ' . $pickupTime);
    $returnAtStr = $schedule['valid'] ? $schedule['returnStr'] : ($returnDate . ' ' . $returnTime);
    $holdRef = trim($_POST['hold_ref'] ?? '');

    // Build Step 3 retry URL for Payment Failed state (empty $refCode preserves existing form state without a hold).
    $buildStep3FailUrl = function ($refCode, $reason = 'declined') use (
        $service, $chauffeurType, $targetCarId, $pickup, $returnLocation,
        $pickupDate, $pickupTime, $returnDate, $returnTime,
        $childSeatQty, $extraDriver, $extraOptions, $meetGreetName, $passengers
    ) {
        $params = [
            'step' => 3,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'car_id' => $targetCarId,
            'pickup' => trim($_POST['pickup'] ?? $pickup),
            'return_location' => trim($_POST['return_location'] ?? ''),
            'pickup_date' => $pickupDate,
            'pickup_time' => $pickupTime,
            'return_date' => $returnDate,
            'return_time' => $returnTime,
            'airport' => trim($_POST['airport'] ?? ''),
            'terminal' => trim($_POST['terminal'] ?? ''),
            'gate' => trim($_POST['gate'] ?? ''),
            'hotel_name' => trim($_POST['hotel_name'] ?? ''),
            'trip_type' => trim($_POST['trip_type'] ?? 'one_way'),
        ];
        if ($refCode !== '') {
            $params['payment_failed'] = $reason;
            $params['hold_ref'] = $refCode;
        }
        if ($childSeatQty > 0) $params['addon_child_seat'] = $childSeatQty;
        if ($extraDriver) $params['addon_extra_driver'] = 1;
        if ($passengers > 0) $params['passengers'] = $passengers;
        if (!empty($extraOptions['meet_greet'])) {
            $params['meet_greet'] = 1;
            $params['meet_greet_name'] = $meetGreetName;
        }
        return 'booking.php?' . http_build_query($params);
    };

    // [US-17a AC2] Invalid card inputs: return to Step 3 with per-field errors without creating or modifying a hold.
    if ($cardCheck !== null && !$cardCheck['valid']) {
        $_SESSION['payment_form_error'] = [
            'errors' => $cardCheck['errors'],
            'card_number' => trim((string)($_POST['card_number'] ?? '')),
            'card_expiry' => trim((string)($_POST['card_expiry'] ?? '')),
        ];
        header('Location: ' . $buildStep3FailUrl($holdRef));
        exit;
    }

    // [US-11a AC5] [US-17a AC2/AC4] [US-17b AC4/AC6] Case A: Retry payment on an active 10-minute PENDING_PAYMENT hold.
    if ($holdRef !== '') {
        $existingHold = findBookingByRef($pdo, $holdRef);
        if (!$existingHold || (int)$existingHold['user_id'] !== $userId || $existingHold['status'] !== 'PENDING_PAYMENT' || (int)$existingHold['lockedUntilTs'] <= time()) {
            header('Location: activities.php?expired=1&ref=' . urlencode($holdRef));
            exit;
        }

        if ($paymentOutcome !== 'success') {
            // Still failing or cancelled in PayPal: keep the original 10-minute hold deadline and re-render Step 3.
            $failUrl = $buildStep3FailUrl($holdRef, $failReason);
            $_SESSION['hold_resume_url'][$holdRef] = $failUrl;
            header('Location: ' . $failUrl);
            exit;
        }

        $statusLabel = ($service === 'chauffeur') ? 'Confirmed & Chauffeur Allocated' : 'Confirmed & Allocated';
        if (completePendingBooking($pdo, $holdRef, $userId, $statusLabel, $paymentMethod)) {
            unset($_SESSION['hold_resume_url'][$holdRef]);
            $confirmedBooking = findBookingByRef($pdo, $holdRef);
            if ($confirmedBooking && $userEmail !== '') {
                $mailRes = sendBookingConfirmationEmail($confirmedBooking, $userEmail, $driverFullName);
                $_SESSION['booking_email_status'][$holdRef] = [
                    'sent' => !empty($mailRes['ok']),
                    'error' => (string)($mailRes['error'] ?? ''),
                    'sent_at' => time(),
                ];
            }
            header('Location: booking-confirmed.php?ref=' . urlencode($holdRef));
        } else {
            header('Location: activities.php?expired=1&ref=' . urlencode($holdRef));
        }
        exit;
    }

    // [US-11a AC4/AC5] Case B: Initial payment attempt — re-verify vehicle availability right before creating/charging the booking.
    $freshBookings = getBookingsForAvailability($pdo);
    $isCarFree = true;
    if ($targetCarId !== '' && $schedule['valid']) {
        $isCarFree = isVehicleAvailable($targetCarId, $schedule['pickupTimestamp'], $schedule['returnTimestamp'], $freshBookings);
    }

    if (!$isCarFree) {
        $redirectParams = http_build_query([
            'step' => 1,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'pickup_date' => $pickupDate,
            'pickup_time' => $pickupTime,
            'return_date' => $returnDate,
            'return_time' => $returnTime,
            'unavailable' => 1,
        ]);
        header('Location: booking.php?' . $redirectParams);
        exit;
    }

    // Determine initial booking status from payment outcome.
    if ($paymentOutcome !== 'success') {
        // [US-11a AC5] Card declined or PayPal cancelled: hold the vehicle for 10 minutes (600s) for retry.
        $status = 'PENDING_PAYMENT';
        $statusLabel = $paymentOutcome === 'cancel' ? 'Payment Pending (PayPal Cancelled · 10m Hold)' : 'Payment Pending (10m Hold)';
        $lockedUntil = date('Y-m-d H:i:s', time() + 600);
    } else {
        // Payment succeeded: confirm the booking immediately.
        $status = 'CONFIRMED';
        if ($isCallCentreMode) {
            $statusLabel = 'Confirmed · ' . $paymentMethod;
        } else {
            $statusLabel = ($service === 'chauffeur') ? 'Confirmed & Chauffeur Allocated' : 'Confirmed & Allocated';
        }
        $lockedUntil = null;
    }

    $assignedDriverText = $driverFullName . ' (DVLA Verified)';
    if ($service === 'chauffeur') {
        $chauffeurName = $selectedVehicle['driver']['fullName'] ?? '';
        $chauffeurBadge = $selectedVehicle['driver']['tflBadgeNo'] ?? '';
        if ($chauffeurName !== '') {
            $assignedDriverText = $chauffeurName . ($chauffeurBadge !== '' ? ' (' . $chauffeurBadge . ')' : ' (TFL Chauffeur)');
        } else {
            $assignedDriverText = 'Chauffeur Assigned · ' . $driverFullName;
        }
    }
    $vehiclePlate = !empty($selectedVehicle['registrationPlate']) ? $selectedVehicle['registrationPlate'] : 'LD26 ECV';

    // Persist booking record to MySQL.
    createBookingRecord($pdo, [
        'ref' => $ref,
        'user_id' => $userId,
        'user_email' => $userEmail,
        'car_id' => $targetCarId,
        'type' => $bookingType,
        'service_title' => $serviceLabel . ' (' . $vehName . ')',
        'pickup' => $pickup,
        'dropoff' => $returnLocation,
        'pickup_at' => $pickupAtStr,
        'return_at' => $returnAtStr,
        'schedule' => $schedule['valid']
            ? $schedule['pickupDisplay'] . ' → ' . $schedule['returnDisplay']
            : date('d/m/Y') . ' at ' . $pickupTime,
        'duration_label' => $schedule['durationLabel'],
        'vehicle_type' => $vehName,
        'driver_name' => $assignedDriverText,
        'driver_vehicle' => $vehName . ' (' . $vehiclePlate . ')',
        'payment_method' => $paymentMethod,
        'total_payable' => round($totalPayable, 2),
        'addons' => $addonItems,
        'passengers' => $passengers,
        'status' => $status,
        'status_label' => $statusLabel,
        'locked_until' => $lockedUntil,
    ]);

    // [US-12b AC5] [US-32a] Record booking channel (ONLINE / CALL_CENTRE) and creating staff ID for Back Office reporting.
    if ($isCallCentreMode && adminColumnExists($pdo, 'bookings', 'channel')) {
        $pdo->prepare("UPDATE bookings SET channel = 'CALL_CENTRE', created_by_staff_id = ? WHERE ref = ?")
            ->execute([(int)($_SESSION['staff']['id'] ?? 0), $ref]);
    }

    // [US-18a] [US-19] On failure stay on Step 3 (Payment Failed); on success send confirmation email and redirect to receipt.
    if ($paymentOutcome !== 'success') {
        // Save Step 3 resume URL so "Complete Payment" in My Bookings returns to the exact checkout state.
        $failUrl = $buildStep3FailUrl($ref, $failReason);
        $_SESSION['hold_resume_url'][$ref] = $failUrl;
        header('Location: ' . $failUrl);
    } else {
        $confirmedBooking = findBookingByRef($pdo, $ref);
        if ($confirmedBooking && $userEmail !== '') {
            $mailRes = sendBookingConfirmationEmail($confirmedBooking, $userEmail, $driverFullName);
            $_SESSION['booking_email_status'][$ref] = [
                'sent' => !empty($mailRes['ok']),
                'error' => (string)($mailRes['error'] ?? ''),
                'sent_at' => time(),
            ];
        }
        header('Location: booking-confirmed.php?ref=' . urlencode($ref));
    }
    exit;
}

// ========================================================
// BOOKING STEP RENDERING (GET)
// ========================================================
$step = (int)($_GET['step'] ?? 1);
if ($step < 1 || $step > 3) {
    $step = 1;
}

$service = ($_GET['service'] ?? 'self_drive') === 'chauffeur' ? 'chauffeur' : 'self_drive';
$isUnder17 = isCustomerUnder17($activeBookingUser);
$showUnder17Banner = !empty($_GET['under17_blocked']);
if ($isUnder17 && $service === 'self_drive') {
    $redirectParams = $_GET;
    $redirectParams['service'] = 'chauffeur';
    $redirectParams['under17_blocked'] = 1;
    unset($redirectParams['car_id']);
    header('Location: booking.php?' . http_build_query($redirectParams));
    exit;
}
$chauffeurType = trim($_GET['chauffeur_type'] ?? 'airport');
if (!in_array($chauffeurType, ['airport', 'hotel', 'daily', 'long_journey'], true)) {
    $chauffeurType = 'airport';
}
$serviceLabel = getServiceLabel($service, $chauffeurType);

// Read schedule and location inputs (leave pick-up empty by default so Step 2 enforces explicit entry).
$pickupStation = trim($_GET['pickup'] ?? '');
$returnLocation = trim($_GET['return_location'] ?? '');
$effectiveReturnLocation = ($returnLocation !== '') ? $returnLocation : $pickupStation;

// Chauffeur-specific journey inputs (Step 2 -> Step 3).
$airport = trim($_GET['airport'] ?? 'Heathrow Airport (LHR)');
$terminal = trim($_GET['terminal'] ?? 'Terminal 2');
$gate = trim($_GET['gate'] ?? '');
$hotelName = trim($_GET['hotel_name'] ?? '');
$tripType = ($_GET['trip_type'] ?? 'one_way') === 'round_trip' ? 'round_trip' : 'one_way';
$meetGreet = isset($_GET['meet_greet']);
$meetGreetName = trim($_GET['meet_greet_name'] ?? '');

if ($service === 'chauffeur' && $chauffeurType === 'airport' && !empty($_GET['airport'])) {
    $pickupStation = $terminal !== '' ? ($airport . ' (' . $terminal . ')') : $airport;
    if ($gate !== '') {
        $pickupStation .= ' · ' . $gate;
    }
    $effectiveReturnLocation = ($returnLocation !== '') ? $returnLocation : 'Central London';
} elseif ($service === 'chauffeur' && $chauffeurType === 'daily' && $returnLocation === '') {
    $effectiveReturnLocation = 'As directed by passenger';
}

$defaultTimes = getDefaultRentalTimestamps();
$defaultPickupTs = $defaultTimes['pickup'];
$defaultReturnTs = $defaultTimes['return'];

$pickupDate = trim($_GET['pickup_date'] ?? date('Y-m-d', $defaultPickupTs));
$pickupTime = trim($_GET['pickup_time'] ?? date('H:i', $defaultPickupTs));
$returnDate = trim($_GET['return_date'] ?? date('Y-m-d', $defaultReturnTs));
$returnTime = trim($_GET['return_time'] ?? date('H:i', $defaultReturnTs));
$carSize = trim($_GET['car_size'] ?? 'all');
$filterSeats = (int)($_GET['seats'] ?? 0);
if (!in_array($filterSeats, [0, 4, 7], true)) {
    $filterSeats = 0;
}
$filterBrand = trim($_GET['brand'] ?? 'all');
$filterMinRating = (float)($_GET['min_rating'] ?? 0);
if (!in_array($filterMinRating, [0.0, 4.5, 4.8, 4.9], true)) {
    $filterMinRating = 0.0;
}
$sort = trim($_GET['sort'] ?? 'rating_desc');
if (!in_array($sort, ['default', 'rating_desc', 'price_asc', 'price_desc', 'seats_desc'], true)) {
    $sort = 'rating_desc';
}
$availableBrands = getAvailableCarBrands($vehicles);

// Validate rental schedule window.
$schedule = parseRentalSchedule($pickupDate, $pickupTime, $returnDate, $returnTime);
if (!$schedule['valid']) {
    $step = 1;
}

// [US-09a AC2/AC3] [US-11a AC1/AC3] Filter available vehicles, apply sorting, and suggest alternative slots if none are available.
$availableVehicles = [];
$alternativeSchedules = [];
if ($schedule['valid']) {
    $baseAvailableVehicles = getAvailableVehicles(
        $vehicles,
        $schedule['pickupTimestamp'],
        $schedule['returnTimestamp'],
        $existingBookings,
        $carSize,
        $service
    );

    $availableVehicles = filterVehicles($baseAvailableVehicles, [
        'seats' => $filterSeats,
        'brand' => $filterBrand,
        'min_rating' => $filterMinRating,
    ]);
    $availableVehicles = sortVehicles($availableVehicles, $sort, $service);

    if ($step === 1 && empty($baseAvailableVehicles)) {
        $alternativeSchedules = findAlternativeSchedules(
            $vehicles,
            $schedule['pickupTimestamp'],
            $schedule['returnTimestamp'],
            $existingBookings,
            $carSize,
            4,
            $service
        );
    }
}

// Locate the selected vehicle for Step 2 or Step 3.
$carId = trim($_GET['car_id'] ?? '');
$holdRef = trim($_GET['hold_ref'] ?? '');
$paymentFailed = !empty($_GET['payment_failed']);
// 'declined' = card declined, 'cancelled' = PayPal cancelled by customer (not charged).
$paymentFailReason = ($_GET['payment_failed'] ?? '') === 'cancelled' ? 'cancelled' : 'declined';
// One-time card validation errors from the previous POST attempt.
$paymentFormError = $_SESSION['payment_form_error'] ?? null;
unset($_SESSION['payment_form_error']);
$activeHoldBooking = null;
if ($holdRef !== '' && !empty($_SESSION['user'])) {
    $foundHold = findBookingByRef($pdo, $holdRef);
    $currentUid = (int)($_SESSION['user']['id'] ?? 0);
    if ($foundHold && (int)$foundHold['user_id'] === $currentUid && $foundHold['status'] === 'PENDING_PAYMENT' && (int)$foundHold['lockedUntilTs'] > time()) {
        $activeHoldBooking = $foundHold;
    }
}
$serverNowTs = time();

$selectedVehicle = null;
if ($carId !== '') {
    $selectedVehicle = findVehicleWithDriverById($pdo, $carId);
    if (!$selectedVehicle) {
        $selectedVehicle = findVehicleById($vehicles, $carId);
    }
    if ($selectedVehicle && !vehicleSupportsService($selectedVehicle, $service)) {
        $selectedVehicle = null;
    }
}

// Return to Step 1 if entering Step 2/3 without a valid available vehicle.
$showUnavailableBanner = !empty($_GET['unavailable']);
if ($step > 1) {
    $isStillAvailable = false;
    if ($selectedVehicle && $schedule['valid']) {
        $ignoreRef = $activeHoldBooking ? $activeHoldBooking['ref'] : '';
        $isStillAvailable = isVehicleAvailable(
            $selectedVehicle['id'],
            $schedule['pickupTimestamp'],
            $schedule['returnTimestamp'],
            $existingBookings,
            $ignoreRef
        );
    }

    if (!$isStillAvailable) {
        if ($selectedVehicle) {
            $showUnavailableBanner = true;
        }
        $step = 1;
        $selectedVehicle = null;
        $carId = '';
        if ($schedule['valid'] && empty($availableVehicles)) {
            $alternativeSchedules = findAlternativeSchedules(
                $vehicles,
                $schedule['pickupTimestamp'],
                $schedule['returnTimestamp'],
                $existingBookings,
                $carSize
            );
        }
    }
}

// [US-06a] [US-09a AC6] [US-02 AC3/AC4] [US-01b AC2] Step 1 browsing is public;
// Step >= 2 requires sign-in, email activation, and complete profile (or an active Call Centre customer).
if ($step >= 2) {
    $currentBookingUrl = 'booking.php?' . http_build_query($_GET);
    if ($isStaffLoggedIn && empty($_SESSION['acting_customer'])) {
        header('Location: call-centre.php');
        exit;
    }
    if (empty($activeBookingUser)) {
        header('Location: login.php?redirect=' . urlencode($currentBookingUrl));
        exit;
    }
    if (!$isCallCentreMode && (int)($activeBookingUser['is_active'] ?? 1) !== 1) {
        header('Location: login.php?mode=activate_sent&redirect=' . urlencode($currentBookingUrl));
        exit;
    }
    if (!$isCallCentreMode && !isUserProfileComplete($activeBookingUser)) {
        header('Location: login.php?mode=profile&redirect=' . urlencode($currentBookingUrl));
        exit;
    }
}

// Read selected add-on options.
$childSeatQty = max(0, min(2, (int)($_GET['addon_child_seat'] ?? 0)));
$childSeat = $childSeatQty > 0;
// [US-12b AC2] Passenger count (collected only for Call Centre bookings).
$passengers = max(0, (int)($_GET['passengers'] ?? 0));
$extraDriver = ($service === 'self_drive') && isset($_GET['addon_extra_driver']);

$extraOptions = [
    'service' => $service,
    'meet_greet' => ($service === 'chauffeur' && $chauffeurType === 'airport' && $meetGreet),
    'meet_greet_name' => $meetGreetName,
    'round_trip' => ($service === 'chauffeur' && $chauffeurType === 'long_journey' && $tripType === 'round_trip'),
];

// Compute itemized pricing for the selected vehicle.
$pricing = null;
if ($selectedVehicle) {
    $rentalHours = $schedule['valid'] ? (float)$schedule['hours'] : 3.0;
    $pricing = calculateRentalPrice($selectedVehicle, $rentalHours, $childSeatQty, $extraDriver, $applyOnlineDiscount, $extraOptions);
}

// Pre-fill saved card number and expiry from My Profile (CVV is never stored).
$cardFormErrors = $paymentFormError['errors'] ?? [];
$cardNumberValue = $paymentFormError['card_number'] ?? trim((string)($activeBookingUser['card_number'] ?? ''));
$cardExpiryValue = $paymentFormError['card_expiry'] ?? trim((string)($activeBookingUser['card_expiry'] ?? ''));

// Shared query string preserving schedule and service selection across steps.
$scheduleQueryParams = http_build_query([
    'service' => $service,
    'chauffeur_type' => $chauffeurType,
    'pickup' => $pickupStation,
    'return_location' => $returnLocation,
    'pickup_date' => $pickupDate,
    'pickup_time' => $pickupTime,
    'return_date' => $returnDate,
    'return_time' => $returnTime,
    'car_size' => $carSize,
    'seats' => $filterSeats,
    'brand' => $filterBrand,
    'min_rating' => $filterMinRating,
    'sort' => $sort,
]);

// [US-10 AC4/AC5] [US-12b AC3] Verify Step 2 required fields, service area, seat capacity, and age >= 17 before entering Step 3.
$ageError = '';
if ($step === 3) {
    $missingRequired = !hasRequiredJourneyFields($service, $chauffeurType, [
        'pickup' => $pickupStation,
        'return_location' => $returnLocation,
        'airport' => $airport,
        'terminal' => $terminal,
        'gate' => $gate,
        'hotel_name' => $hotelName,
        'meet_greet' => $meetGreet,
        'meet_greet_name' => $meetGreetName,
    ]);

    if ($missingRequired) {
        $step = 2;
        $ageError = 'Please fill in all required fields (*) before continuing to payment.';
    } else {
        $locPickupInput = ($service === 'chauffeur' && $chauffeurType === 'airport') ? $airport : $pickupStation;
        $locValidation = validateBookingLocations($pdo, $service, $chauffeurType, $locPickupInput, $returnLocation);

        $passengerError = $isCallCentreMode ? getPassengerCountError($passengers, $selectedVehicle) : '';

        if (!$locValidation['valid']) {
            $step = 2;
            $ageError = $locValidation['error'];
        } elseif ($passengerError !== '') {
            $step = 2;
            $ageError = $passengerError;
        } else {
            if ($service !== 'chauffeur' || $chauffeurType !== 'airport') {
                $pickupStation = $locValidation['pickupLabel'];
            }
            $effectiveReturnLocation = $locValidation['dropoffLabel'];

            $step3Params = [
            'step' => 3,
            'service' => $service,
            'chauffeur_type' => $chauffeurType,
            'car_id' => $carId,
            'pickup' => $pickupStation,
            'return_location' => $returnLocation,
            'pickup_date' => $pickupDate,
            'pickup_time' => $pickupTime,
            'return_date' => $returnDate,
            'return_time' => $returnTime,
            'car_size' => $carSize,
            'airport' => $airport,
            'terminal' => $terminal,
            'gate' => $gate,
            'hotel_name' => $hotelName,
            'trip_type' => $tripType,
        ];
        if ($childSeatQty > 0) $step3Params['addon_child_seat'] = $childSeatQty;
        if ($extraDriver) $step3Params['addon_extra_driver'] = 1;
        if ($passengers > 0) $step3Params['passengers'] = $passengers;
        if ($meetGreet) {
            $step3Params['meet_greet'] = 1;
            $step3Params['meet_greet_name'] = $meetGreetName;
        }

        $targetStep3Url = 'booking.php?' . http_build_query($step3Params);

        if (empty($activeBookingUser)) {
            header('Location: ' . ($isStaffLoggedIn ? 'call-centre.php' : 'login.php?redirect=' . urlencode($targetStep3Url)));
            exit;
        }

        if (!canProceedToSelfDrivePayment($activeBookingUser, $service)) {
            $step = 2;
            $ageError = 'Customer must be at least 17 years old to rent a self-drive vehicle. Chauffeur Drive is still available.';
        }
        // Do not create a 10-minute hold on GET Step 3; PENDING_PAYMENT is created only when payment submission fails.
        }
    }
}

// Render booking view.
include __DIR__ . '/templates/booking.html.php';
