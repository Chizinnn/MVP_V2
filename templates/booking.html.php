<?php
$hasSchedule = !empty($schedule['valid']);
$pickupDisplay = $hasSchedule ? $schedule['pickupDisplay'] : ($pickupDate . ' ' . $pickupTime);
$returnDisplay = $hasSchedule ? $schedule['returnDisplay'] : ($returnDate . ' ' . $returnTime);
$durationStr = $hasSchedule ? $schedule['durationLabel'] : ($schedule['error'] ?: 'Invalid Schedule');
$rentalHours = $hasSchedule ? (float)$schedule['hours'] : 3.0;
if ($rentalHours == (int)$rentalHours) {
    $hoursText = (string)(int)$rentalHours;
} else {
    $hoursText = (string)$rentalHours;
}

$carParam = $carId !== '' ? '&car_id=' . urlencode($carId) : '';
$addonParam = ($childSeatQty > 0 ? '&addon_child_seat=' . $childSeatQty : '')
    . ($extraDriver ? '&addon_extra_driver=1' : '')
    . ($meetGreet ? '&meet_greet=1' . ($meetGreetName !== '' ? '&meet_greet_name=' . urlencode($meetGreetName) : '') : '');

$driverFirstName = trim($_GET['first_name'] ?? 'David');
$driverLastName = trim($_GET['last_name'] ?? 'Miller');

$timeOptions = [];
for ($h = 0; $h < 24; $h++) {
    for ($m = 0; $m < 60; $m += 30) {
        $timeOptions[] = sprintf('%02d:%02d', $h, $m);
    }
}
$carSizeOptions = [
    'all' => 'All Sizes',
    'saloon' => 'Saloon (4 Seats)',
    'estate' => 'Estate (4 Seats+)',
    'mpv' => 'MPV (7-8 Seats)',
    'ev' => 'Electric EV',
    'vip' => 'VIP Luxury',
];
$sortOptions = [
    'rating_desc' => 'Highest Rated',
    'default' => 'Recommended',
    'price_asc' => 'Price: Low to High',
    'price_desc' => 'Price: High to Low',
    'seats_desc' => 'Seats: Most first',
];
$seatFilterOptions = [
    0 => 'All Seats',
    4 => '4+ Seats',
    7 => '7+ Seats',
];
$ratingFilterOptions = [
    '0' => 'All Ratings',
    '4.8' => '4.8+ ★',
    '4.9' => '4.9+ ★',
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Choose Your Vehicle — The Suite Checkout | ECAR</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/ecar-favicon.svg">
  
  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  
  <!-- Google Fonts: Manrope, Playfair Display, DM Mono, Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@300;400;500&family=Manrope:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            enterprise: {
              green: '#007A53',
              greenDark: '#00583B',
              greenMint: '#EDF7F0',
              black: '#11161B',
              slate: '#1B252C',
              grayText: '#666F78',
              border: '#D8DCE1'
            },
            luxury: {
              paper: '#F4F1EA',
              deep: '#0B1210',
              ink: '#101513',
              champagne: '#C9B995',
              champagneLight: '#F3EFE6'
            }
          },
          fontFamily: {
            sans: ['"Manrope"', '"Inter"', 'sans-serif'],
            serif: ['"Playfair Display"', 'serif'],
            mono: ['"DM Mono"', 'monospace']
          }
        }
      }
    }
  </script>

  <!-- External Stylesheet -->
  <link rel="stylesheet" href="assets/CSS/style.css?v=2">
</head>
<body class="bg-[#F4F1EA] text-[#101513] min-h-screen flex flex-col justify-between">
  <?php include __DIR__ . '/partials/staff-banner.html.php'; ?>

  <!-- THE SUITE CONTAINER -->
  <div class="suite-fullscreen-page !relative !inset-auto !z-auto max-w-[1440px] mx-auto p-4 sm:p-6 lg:p-8 w-full">
    
    <!-- Top Heading Bar (Compact) -->
    <div class="suite-checkout-heading">
      <div>
        <?php
          $backHomeParams = ['service' => $service];
          if ($service === 'chauffeur' && !empty($chauffeurType)) {
              $backHomeParams['tab'] = $chauffeurType;
          }
          $backHomeUrl = 'index.php?' . http_build_query($backHomeParams);
        ?>
        <a href="<?= htmlspecialchars($backHomeUrl) ?>" class="suite-back-link">
          <span>←</span>
          <span>Back to Home</span>
        </a>
        <?php
          if ($step === 1) {
              $pageHeading = 'Choose your vehicle.';
          } elseif ($step === 2) {
              $pageHeading = ($service === 'chauffeur') ? 'Chauffeur Trip Details' : 'Pick-up & Return';
          } else {
              $pageHeading = 'Confirm & Pay';
          }
        ?>
        <h2 class="suite-title"><?= htmlspecialchars($pageHeading) ?></h2>
      </div>

      <div class="hidden md:flex items-center bg-white border border-black/10 rounded-xl px-4 py-2.5 gap-4 shadow-2xs text-xs">
        <div>
          <span class="block text-[10px] font-mono uppercase tracking-wider text-slate-400">Service</span>
          <strong class="font-bold text-slate-900"><?= htmlspecialchars($serviceLabel) ?></strong>
        </div>

        <span class="h-6 w-px bg-slate-200" aria-hidden="true"></span>

        <div>
          <span class="block text-[10px] font-mono uppercase tracking-wider text-slate-400">Schedule</span>
          <div class="flex items-center gap-2">
            <strong class="font-mono text-slate-900"><?= htmlspecialchars($pickupDisplay) ?> → <?= htmlspecialchars($returnDisplay) ?></strong>
            <span class="px-1.5 py-0.5 rounded bg-emerald-50 text-emerald-800 font-mono text-[11px] font-bold">
              <?= htmlspecialchars($durationStr) ?>
            </span>
          </div>
        </div>

        <?php if (!empty($carSize) && $carSize !== 'all'): ?>
          <span class="h-6 w-px bg-slate-200" aria-hidden="true"></span>
          <div>
            <span class="block text-[10px] font-mono uppercase tracking-wider text-slate-400">Size</span>
            <strong class="font-bold text-slate-900 uppercase"><?= htmlspecialchars($carSize) ?></strong>
          </div>
        <?php endif; ?>

        <?php if ($step === 1): ?>
          <span class="h-6 w-px bg-slate-200" aria-hidden="true"></span>
          <div class="text-right">
            <span class="block text-[10px] font-mono uppercase tracking-wider text-slate-400">Vehicles</span>
            <strong class="font-mono font-bold text-emerald-700"><?= count($availableVehicles) ?> Available</strong>
          </div>
        <?php endif; ?>
      </div>
    </div>

    <!-- Stepper Navigation Pills Bar -->
    <div class="suite-stepper-bar">
      <div class="flex items-center gap-3 sm:gap-6">
        <a href="booking.php?step=1&amp;<?= htmlspecialchars($scheduleQueryParams . $carParam) ?>" class="suite-step-pill <?= $step === 1 ? 'active' : '' ?>">
          <span class="suite-step-num">1</span>
          <span class="suite-step-name">Choose Vehicle</span>
        </a>
        <span class="text-slate-300 text-xs">→</span>
        <?php if ($step >= 2 && $selectedVehicle): ?>
          <a href="booking.php?step=2&amp;<?= htmlspecialchars($scheduleQueryParams . $carParam) ?>" class="suite-step-pill <?= $step === 2 ? 'active' : '' ?>">
            <span class="suite-step-num">2</span>
            <span class="suite-step-name">Pick-up &amp; Return</span>
          </a>
        <?php else: ?>
          <span class="suite-step-pill locked pointer-events-none select-none">
            <span class="suite-step-num">2</span>
            <span class="suite-step-name">Pick-up &amp; Return</span>
          </span>
        <?php endif; ?>
        <span class="text-slate-300 text-xs">→</span>
        <?php if ($step >= 3 && $selectedVehicle): ?>
          <a href="booking.php?step=3&amp;<?= htmlspecialchars($scheduleQueryParams . $carParam . $addonParam) ?>" class="suite-step-pill active">
            <span class="suite-step-num">3</span>
            <span class="suite-step-name">Payment</span>
          </a>
        <?php else: ?>
          <span class="suite-step-pill locked pointer-events-none select-none">
            <span class="suite-step-num">3</span>
            <span class="suite-step-name">Payment</span>
          </span>
        <?php endif; ?>
      </div>
    </div>

    <?php if ($step === 1): ?>
      <!-- ========================================================
           STEP 1: AVAILABLE VEHICLES GRID (CARD LAYOUT)
           ======================================================== -->
      <section id="checkoutStep1" class="mt-6 sm:mt-8 space-y-6">

        <?php if (!empty($showUnder17Banner)): ?>
          <div class="rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-950 flex items-start gap-3">
            <span class="px-2 py-0.5 rounded bg-amber-200 font-mono text-[11px] font-bold uppercase tracking-wider text-amber-900 shrink-0 mt-0.5">Age Restriction</span>
            <p class="font-medium leading-relaxed">
              Customers under 17 cannot access Hire without Driver (Self-Drive). We have switched you to Hire with Driver (Chauffeur Drive).
            </p>
          </div>
        <?php endif; ?>

        <?php if (!empty($showUnavailableBanner)): ?>
          <div class="rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 text-sm text-amber-950 flex items-start gap-3">
            <span class="px-2 py-0.5 rounded bg-amber-200 font-mono text-[11px] font-bold uppercase tracking-wider text-amber-900 shrink-0 mt-0.5">Unavailable</span>
            <p class="font-medium leading-relaxed">
              This vehicle was just booked or placed on a 10-minute payment hold by another customer. Please choose another available vehicle or adjust your schedule.
            </p>
          </div>
        <?php endif; ?>

        <!-- Inline Search, Filter & Sort Bar (Keep user on results page) -->
        <form id="bookingInlineFilterForm" action="booking.php" method="GET" class="bg-white rounded-2xl border border-black/10 p-4 shadow-sm">
          <input type="hidden" name="step" value="1">
          <input type="hidden" name="service" value="<?= htmlspecialchars($service) ?>">
          <input type="hidden" name="chauffeur_type" value="<?= htmlspecialchars($chauffeurType) ?>">
          <input type="hidden" name="pickup" value="<?= htmlspecialchars($pickupStation) ?>">
          <input type="hidden" name="return_location" value="<?= htmlspecialchars($returnLocation) ?>">

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
            <!-- Pick-up Date & Time -->
            <div class="lg:col-span-3">
              <label class="block text-[11px] font-mono uppercase tracking-wider text-slate-500 mb-1">Pick-up</label>
              <div class="flex gap-1.5">
                <input
                  type="date"
                  name="pickup_date"
                  id="inlinePickupDate"
                  min="<?= date('Y-m-d') ?>"
                  value="<?= htmlspecialchars($pickupDate) ?>"
                  class="w-full min-w-0 px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-900 focus:outline-none focus:border-emerald-700"
                >
                <select
                  name="pickup_time"
                  id="inlinePickupTime"
                  class="w-24 shrink-0 px-2 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-900 focus:outline-none focus:border-emerald-700 cursor-pointer"
                >
                  <?php foreach ($timeOptions as $tOpt): ?>
                    <option value="<?= $tOpt ?>" <?= $pickupTime === $tOpt ? 'selected' : '' ?>><?= $tOpt ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <!-- Return Date & Time -->
            <div class="lg:col-span-3">
              <label class="block text-[11px] font-mono uppercase tracking-wider text-slate-500 mb-1">Return</label>
              <div class="flex gap-1.5">
                <input
                  type="date"
                  name="return_date"
                  id="inlineReturnDate"
                  min="<?= date('Y-m-d') ?>"
                  value="<?= htmlspecialchars($returnDate) ?>"
                  class="w-full min-w-0 px-2.5 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-900 focus:outline-none focus:border-emerald-700"
                >
                <select
                  name="return_time"
                  id="inlineReturnTime"
                  class="w-24 shrink-0 px-2 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-900 focus:outline-none focus:border-emerald-700 cursor-pointer"
                >
                  <?php foreach ($timeOptions as $tOpt): ?>
                    <option value="<?= $tOpt ?>" <?= $returnTime === $tOpt ? 'selected' : '' ?>><?= $tOpt ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
            </div>

            <!-- Car Size Filter -->
            <div class="lg:col-span-2">
              <label for="inlineCarSize" class="block text-[11px] font-mono uppercase tracking-wider text-slate-500 mb-1">Car Size</label>
              <select
                name="car_size"
                id="inlineCarSize"
                class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-900 focus:outline-none focus:border-emerald-700 cursor-pointer"
              >
                <?php foreach ($carSizeOptions as $val => $label): ?>
                  <option value="<?= $val ?>" <?= $carSize === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Sort Order -->
            <div class="lg:col-span-2">
              <label for="inlineSort" class="block text-[11px] font-mono uppercase tracking-wider text-slate-500 mb-1">Sort by</label>
              <select
                name="sort"
                id="inlineSort"
                class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-900 focus:outline-none focus:border-emerald-700 cursor-pointer"
              >
                <?php foreach ($sortOptions as $val => $label): ?>
                  <option value="<?= $val ?>" <?= ($sort ?? 'rating_desc') === $val ? 'selected' : '' ?>><?= htmlspecialchars($label) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <!-- Update CTA -->
            <div class="lg:col-span-2">
              <button
                type="submit"
                id="btnInlineUpdateSearch"
                class="w-full h-[34px] px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold transition cursor-pointer shadow-xs"
              >
                Update Results
              </button>
            </div>
          </div>

          <!-- Second Row: Browse Filters (Seats, Brand, Rating - US-09a AC2) -->
          <div class="grid grid-cols-1 sm:grid-cols-3 lg:grid-cols-12 gap-3 items-end mt-3 pt-3 border-t border-slate-100">
            <div class="lg:col-span-3">
              <label for="inlineSeats" class="block text-[11px] font-mono uppercase tracking-wider text-slate-500 mb-1">Seating Capacity</label>
              <select
                name="seats"
                id="inlineSeats"
                onchange="this.form.submit()"
                class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-900 focus:outline-none focus:border-emerald-700 cursor-pointer"
              >
                <?php foreach ($seatFilterOptions as $sVal => $sLabel): ?>
                  <option value="<?= (int)$sVal ?>" <?= (int)($filterSeats ?? 0) === (int)$sVal ? 'selected' : '' ?>><?= htmlspecialchars($sLabel) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="lg:col-span-3">
              <label for="inlineBrand" class="block text-[11px] font-mono uppercase tracking-wider text-slate-500 mb-1">Brand</label>
              <select
                name="brand"
                id="inlineBrand"
                onchange="this.form.submit()"
                class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-900 focus:outline-none focus:border-emerald-700 cursor-pointer"
              >
                <option value="all">All Brands</option>
                <?php foreach (($availableBrands ?? []) as $bName): ?>
                  <option value="<?= htmlspecialchars($bName) ?>" <?= strcasecmp($filterBrand ?? 'all', $bName) === 0 ? 'selected' : '' ?>><?= htmlspecialchars($bName) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="lg:col-span-3">
              <label for="inlineRating" class="block text-[11px] font-mono uppercase tracking-wider text-slate-500 mb-1">Minimum Rating</label>
              <select
                name="min_rating"
                id="inlineRating"
                onchange="this.form.submit()"
                class="w-full px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 text-xs font-bold text-slate-900 focus:outline-none focus:border-emerald-700 cursor-pointer"
              >
                <?php foreach ($ratingFilterOptions as $rVal => $rLabel): ?>
                  <option value="<?= htmlspecialchars($rVal) ?>" <?= (string)($filterMinRating ?? 0) === $rVal ? 'selected' : '' ?>><?= htmlspecialchars($rLabel) ?></option>
                <?php endforeach; ?>
              </select>
            </div>

            <div class="lg:col-span-3 flex items-center justify-end">
              <span class="text-xs font-mono text-slate-500">
                Showing <strong class="text-slate-900"><?= count($availableVehicles) ?></strong> vehicle(s)
              </span>
            </div>
          </div>
        </form>

        <?php if (!$hasSchedule): ?>
          <div class="bg-white rounded-2xl border border-red-200 p-10 text-center space-y-4 shadow-sm">
            <p class="text-lg font-serif text-slate-900">Invalid rental schedule</p>
            <p class="text-sm text-slate-600"><?= htmlspecialchars($schedule['error'] ?? 'Please select a valid pick-up and return time.') ?></p>
            <a href="hero-ev.php" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-700 text-white text-xs font-bold hover:bg-emerald-800 transition">
              ← Back to Search Form
            </a>
          </div>

        <?php elseif (empty($availableVehicles)): ?>
          <div class="bg-white rounded-2xl border border-black/10 p-8 sm:p-10 text-center space-y-5 shadow-sm">
            <div class="space-y-2">
              <?php if (!empty($baseAvailableVehicles)): ?>
                <p class="text-lg font-serif text-slate-900">No vehicles match your selected filters</p>
                <p class="text-sm text-slate-600">Try clearing the seating capacity, brand, or rating filter to view <?= count($baseAvailableVehicles) ?> available vehicle(s).</p>
              <?php else: ?>
                <p class="text-lg font-serif text-slate-900">No vehicles available for this schedule</p>
                <p class="text-sm text-slate-600">All vehicles are currently booked during <?= htmlspecialchars($pickupDisplay) ?> → <?= htmlspecialchars($returnDisplay) ?>.</p>
              <?php endif; ?>
            </div>

            <?php if (!empty($baseAvailableVehicles)): ?>
              <div>
                <a href="booking.php?<?= htmlspecialchars(http_build_query(['step' => 1, 'service' => $service, 'chauffeur_type' => $chauffeurType, 'pickup_date' => $pickupDate, 'pickup_time' => $pickupTime, 'return_date' => $returnDate, 'return_time' => $returnTime, 'car_size' => 'all'])) ?>" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-700 text-white text-xs font-bold hover:bg-emerald-800 transition">
                  Reset Filters
                </a>
              </div>
            <?php endif; ?>

            <?php if (!empty($alternativeSchedules)): ?>
              <div class="max-w-2xl mx-auto pt-2 text-left space-y-3">
                <p class="text-xs font-mono font-bold uppercase tracking-wider text-emerald-800 text-center">
                  Alternative Nearby Times Available — Choose another time:
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <?php foreach ($alternativeSchedules as $alt): ?>
                    <?php
                      $altUrl = 'booking.php?' . http_build_query([
                          'step' => 1,
                          'service' => $service,
                          'chauffeur_type' => $chauffeurType,
                          'pickup' => $pickupStation,
                          'return_location' => $returnLocation,
                          'pickup_date' => $alt['pickup_date'],
                          'pickup_time' => $alt['pickup_time'],
                          'return_date' => $alt['return_date'],
                          'return_time' => $alt['return_time'],
                          'car_size' => $carSize,
                      ]);
                    ?>
                    <a href="<?= htmlspecialchars($altUrl) ?>" class="p-3.5 rounded-xl border border-emerald-200 bg-emerald-50/60 hover:bg-emerald-100/70 hover:border-emerald-600 transition flex items-center justify-between gap-3">
                      <div class="text-xs">
                        <strong class="block font-mono text-slate-900"><?= htmlspecialchars($alt['pickupDisplay']) ?> → <?= htmlspecialchars($alt['returnDisplay']) ?></strong>
                        <span class="text-emerald-800 font-semibold"><?= (int)$alt['availableCount'] ?> vehicle(s) available</span>
                      </div>
                      <span class="text-xs font-bold text-emerald-800 shrink-0">Select →</span>
                    </a>
                  <?php endforeach; ?>
                </div>
              </div>
            <?php endif; ?>

            <div class="pt-1">
              <a href="hero-ev.php" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-700 text-white text-xs font-bold hover:bg-emerald-800 transition">
                ← Modify Pick-up / Return Dates
              </a>
            </div>
          </div>

        <?php else: ?>
          <!-- 4-Column Car Card Grid -->
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
            <?php foreach ($availableVehicles as $car): ?>
              <?php
                $cardPrice = calculateRentalPrice($car, $rentalHours, false, false, !empty($applyOnlineDiscount), ['service' => $service]);
                $detailUrl = 'car-detail.php?car_id=' . urlencode($car['id']) . '&' . $scheduleQueryParams;
                $selectUrl = 'booking.php?step=2&car_id=' . urlencode($car['id']) . '&' . $scheduleQueryParams;
              ?>
              <article class="bg-white rounded-2xl border border-black/10 overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-0.5 transition-all flex flex-col justify-between">
                <a href="<?= htmlspecialchars($detailUrl) ?>" class="block group cursor-pointer">
                  <!-- Car Image -->
                  <div class="relative aspect-[16/10] bg-slate-100 overflow-hidden">
                    <img
                      src="<?= htmlspecialchars($car['image']) ?>"
                      alt="<?= htmlspecialchars($car['name']) ?>"
                      class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                      loading="lazy"
                    >
                    <span class="absolute top-3 left-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-black/70 backdrop-blur-xs text-white text-[10px] font-mono font-bold">
                      AVAILABLE
                    </span>
                    <span class="absolute top-3 right-3 inline-flex items-center gap-1 px-2 py-1 rounded-full bg-amber-50/95 text-amber-900 border border-amber-200 text-[11px] font-mono font-bold">
                      ★ <?= number_format((float)($car['rating'] ?? 4.80), 2) ?>
                    </span>
                  </div>

                  <!-- Car Info -->
                  <div class="p-4 space-y-2.5">
                    <div class="flex items-start justify-between gap-2">
                      <h3 class="text-base font-extrabold text-slate-900 group-hover:text-emerald-800 transition-colors leading-snug">
                        <?= htmlspecialchars($car['name']) ?>
                      </h3>
                      <span class="text-[10px] font-mono uppercase tracking-wider text-slate-500 shrink-0 pt-1">
                        <?= htmlspecialchars($car['category']) ?>
                      </span>
                    </div>

                    <div class="flex items-center gap-2.5 text-xs text-slate-600 font-medium flex-wrap">
                      <span><?= (int)$car['seats'] ?> Seats</span>
                      <span class="text-slate-300">·</span>
                      <span><?= htmlspecialchars($car['classCode']) ?></span>
                      <span class="text-slate-300">·</span>
                      <span class="text-amber-700 font-semibold">★ <?= number_format((float)($car['rating'] ?? 4.80), 2) ?></span>
                    </div>
                  </div>
                </a>

                <!-- Card Footer: Price & Select CTA -->
                <div class="px-4 py-3.5 border-t border-slate-100 bg-slate-50/60 flex items-center justify-between gap-3">
                  <div>
                    <div class="flex items-baseline gap-1">
                      <strong class="text-lg font-mono font-extrabold text-emerald-700">£<?= number_format((float)$cardPrice['hourlyRate'], 2) ?></strong>
                      <span class="text-[11px] text-slate-500 font-medium">/hr</span>
                    </div>
                    <span class="text-[10px] font-mono text-slate-500 block">
                      Est. £<?= number_format($cardPrice['baseFare'], 2) ?> (<?= $hoursText ?>h)
                    </span>
                  </div>

                  <a
                    href="<?= htmlspecialchars($selectUrl) ?>"
                    class="px-4 py-2 rounded-xl bg-[#0B1210] hover:bg-emerald-800 text-white text-xs font-bold transition-colors whitespace-nowrap"
                  >
                    Select Car →
                  </a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

      </section>

    <?php elseif ($step === 2 && $selectedVehicle): ?>
      <!-- ========================================================
           STEP 2: DRIVER & LICENCE DETAILS
           ======================================================== -->
      <div id="checkoutStep2" class="suite-step-grid">
        <!-- Left: Selected Vehicle Recap (70% Image / 30% Summary) -->
        <section class="bg-[#141a18] text-white flex flex-col overflow-hidden min-h-[480px]">
          <!-- 70%: Vehicle Image -->
          <div class="relative w-full h-[320px] lg:h-[70%] bg-cover bg-center border-b border-white/10" style="background-image: url('<?= htmlspecialchars($selectedVehicle['image']) ?>');">
            <div class="absolute inset-0 bg-gradient-to-t from-[#141a18]/70 via-transparent to-transparent"></div>
            <span class="absolute top-4 left-4 bg-black/70 text-emerald-400 text-[10px] font-mono font-bold px-2.5 py-1 rounded">CONFIRMED ALLOCATION</span>
          </div>

          <!-- 30%: Compact Vehicle Details -->
          <div class="p-6 lg:h-[30%] flex flex-col justify-between gap-3">
            <div class="flex items-start justify-between gap-4">
              <div>
                <p class="text-[10px] font-mono uppercase tracking-widest text-emerald-400 mb-1">
                  <?= htmlspecialchars($selectedVehicle['classCode']) ?> · <?= htmlspecialchars($selectedVehicle['category']) ?>
                </p>
                <h3 class="text-xl sm:text-2xl font-serif text-white leading-snug"><?= htmlspecialchars($selectedVehicle['name']) ?></h3>
              </div>
              <div class="text-right shrink-0">
                <?php $step2Rate = ($service === 'chauffeur' && isset($selectedVehicle['chauffeurPrice'])) ? (float)$selectedVehicle['chauffeurPrice'] : (float)$selectedVehicle['grossPrice']; ?>
                <strong class="text-xl font-mono font-bold text-emerald-400">£<?= number_format($step2Rate, 2) ?></strong>
                <span class="block text-[10px] text-slate-400">/hr</span>
              </div>
            </div>

            <div class="pt-3 border-t border-white/10 flex flex-wrap items-center justify-between gap-2 text-xs text-slate-300">
              <span><?= (int)$selectedVehicle['seats'] ?> Seats ·Unlimited Mileage</span>
            </div>
          </div>
        </section>

        <!-- Right: Pick-up & Return Location + Add-ons Form -->
        <section class="suite-concierge-panel flex flex-col justify-between">
          <form action="booking.php" method="GET" class="h-full flex flex-col justify-between gap-6">
            <div>
              <input type="hidden" name="step" value="3">
              <input type="hidden" name="service" value="<?= htmlspecialchars($service) ?>">
              <input type="hidden" name="chauffeur_type" value="<?= htmlspecialchars($chauffeurType) ?>">
              <input type="hidden" name="car_id" value="<?= htmlspecialchars($selectedVehicle['id']) ?>">
              <input type="hidden" name="car_size" value="<?= htmlspecialchars($carSize) ?>">
              <input type="hidden" name="pickup_date" value="<?= htmlspecialchars($pickupDate) ?>">
              <input type="hidden" name="pickup_time" value="<?= htmlspecialchars($pickupTime) ?>">
              <input type="hidden" name="return_date" value="<?= htmlspecialchars($returnDate) ?>">
              <input type="hidden" name="return_time" value="<?= htmlspecialchars($returnTime) ?>">

              <div class="flex items-center justify-between bg-[#141a18] text-white px-4 py-3 mb-5">
                <span class="text-xs sm:text-sm font-bold tracking-wider uppercase"><?= htmlspecialchars($serviceLabel) ?></span>
                <span class="text-xs font-mono font-bold text-emerald-400">STEP 2 OF 3</span>
              </div>

              <?php if (!empty($ageError)): ?>
                <div class="mb-5 p-3.5 rounded-xl bg-red-50 border border-red-200 text-sm font-semibold text-red-700">
                  <?= htmlspecialchars($ageError) ?>
                </div>
              <?php endif; ?>

              <?php if ($service === 'self_drive'): ?>
                <div class="space-y-5">
                  <div class="suite-field relative js-loc-picker">
                    <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Pick-up Location *</label>
                    <div class="relative flex items-center">
                      <input name="pickup" type="text" autocomplete="off" placeholder="Enter pick-up address or station" class="js-loc-input suite-underline-input !text-base sm:!text-lg !py-2.5 !pr-10 font-medium text-slate-900 placeholder:text-slate-400" required value="<?= htmlspecialchars($pickupStation) ?>">
                      <button type="button" aria-label="Show supported London locations" class="js-loc-toggle absolute right-1 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-black/5 transition cursor-pointer">
                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                      </button>
                    </div>
                    <div class="js-loc-menu hidden absolute left-0 right-0 top-full mt-1.5 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-40 py-1"></div>
                  </div>

                  <div class="suite-field relative js-loc-picker">
                    <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Return Location <span class="text-slate-400 font-normal">(Optional)</span></label>
                    <div class="relative flex items-center">
                      <input name="return_location" type="text" autocomplete="off" placeholder="Same as pick-up location if left blank" class="js-loc-input suite-underline-input !text-base sm:!text-lg !py-2.5 !pr-10 font-medium text-slate-900 placeholder:text-slate-400" value="<?= htmlspecialchars($returnLocation) ?>">
                      <button type="button" aria-label="Show supported London locations" class="js-loc-toggle absolute right-1 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-black/5 transition cursor-pointer">
                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                      </button>
                    </div>
                    <div class="js-loc-menu hidden absolute left-0 right-0 top-full mt-1.5 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-40 py-1"></div>
                  </div>
                </div>

                <!-- Optional Add-ons (Self-Drive) -->
                <div class="mt-6 pt-5 border-t border-black/10">
                  <p class="text-xs font-bold uppercase tracking-wider text-[#101513] mb-3 font-mono">Optional Add-ons</p>
                  <div class="space-y-2.5">
                    <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-[#f4f1ea] border border-black/10 hover:border-emerald-700/40 text-sm transition">
                      <div>
                        <span class="block font-semibold text-slate-800">Child Safety Seat (Group 0+/1/2)</span>
                        <span class="block text-xs text-slate-500">£5.00 each · Max 2 seats</span>
                      </div>
                      <select name="addon_child_seat" aria-label="Child Safety Seat quantity" class="rounded-lg border border-slate-300 bg-white px-2.5 py-1.5 font-mono text-xs font-bold text-slate-900 cursor-pointer">
                        <option value="0" <?= $childSeatQty === 0 ? 'selected' : '' ?>>0 (£0.00)</option>
                        <option value="1" <?= $childSeatQty === 1 ? 'selected' : '' ?>>1 (+£5.00)</option>
                        <option value="2" <?= $childSeatQty === 2 ? 'selected' : '' ?>>2 (+£10.00)</option>
                      </select>
                    </div>
                    <label class="flex items-center justify-between p-3.5 rounded-xl bg-[#f4f1ea] border border-black/10 hover:border-emerald-700/40 cursor-pointer text-sm select-none transition">
                      <span class="flex items-center gap-3">
                        <input type="checkbox" name="addon_extra_driver" value="1" <?= $extraDriver ? 'checked' : '' ?> class="accent-emerald-700 w-4 h-4 cursor-pointer">
                        <span class="font-semibold text-slate-800">Additional Authorized Driver</span>
                      </span>
                      <span class="font-bold text-slate-900 font-mono">+£10.00</span>
                    </label>
                  </div>
                </div>

              <?php elseif ($chauffeurType === 'airport'): ?>
                <div class="space-y-4">
                  <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="suite-field">
                      <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Arrival Airport *</label>
                      <select name="airport" required class="suite-underline-input !text-base !py-2.5 font-medium text-slate-900 bg-transparent">
                        <?php foreach (['Heathrow Airport (LHR)', 'Gatwick Airport (LGW)', 'City Airport (LCY)', 'Stansted Airport (STN)', 'Luton Airport (LTN)'] as $ap): ?>
                          <option value="<?= htmlspecialchars($ap) ?>" <?= $airport === $ap ? 'selected' : '' ?>><?= htmlspecialchars($ap) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                    <div class="suite-field">
                      <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Terminal *</label>
                      <select name="terminal" required class="suite-underline-input !text-base !py-2.5 font-medium text-slate-900 bg-transparent">
                        <?php foreach (['Terminal 2', 'Terminal 3', 'Terminal 4', 'Terminal 5', 'North Terminal', 'South Terminal', 'Main Terminal'] as $tm): ?>
                          <option value="<?= htmlspecialchars($tm) ?>" <?= $terminal === $tm ? 'selected' : '' ?>><?= htmlspecialchars($tm) ?></option>
                        <?php endforeach; ?>
                      </select>
                    </div>
                  </div>

                  <div class="suite-field">
                    <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Gate *</label>
                    <input name="gate" type="text" required placeholder="e.g. Gate 3 / Arrivals Gate A" class="suite-underline-input !text-base sm:!text-lg !py-2.5 font-medium text-slate-900" value="<?= htmlspecialchars($gate) ?>">
                  </div>

                  <div class="suite-field relative js-loc-picker">
                    <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Drop-off Destination *</label>
                    <div class="relative flex items-center">
                      <input name="return_location" type="text" autocomplete="off" required placeholder="Hotel, postcode or London address..." class="js-loc-input suite-underline-input !text-base sm:!text-lg !py-2.5 !pr-10 font-medium text-slate-900" value="<?= htmlspecialchars($returnLocation) ?>">
                      <button type="button" aria-label="Show supported London locations" class="js-loc-toggle absolute right-1 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-black/5 transition cursor-pointer">
                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                      </button>
                    </div>
                    <div class="js-loc-menu hidden absolute left-0 right-0 top-full mt-1.5 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-40 py-1"></div>
                  </div>

                  <div class="space-y-3 p-3.5 rounded-xl bg-[#f4f1ea] border border-black/10 hover:border-emerald-700/40 transition">
                    <label class="flex items-center justify-between cursor-pointer text-sm select-none">
                      <span class="flex items-center gap-3">
                        <input type="checkbox" id="meetGreetCheckbox" name="meet_greet" value="1" <?= ($meetGreet || !isset($_GET['step']) || $_GET['step'] === '2') ? 'checked' : '' ?> class="accent-emerald-700 w-4 h-4 cursor-pointer">
                        <span class="font-semibold text-slate-800">Meet &amp; Greet in Arrivals</span>
                      </span>
                      <span class="font-bold text-slate-900 font-mono">+£15.00</span>
                    </label>
                    <div id="meetGreetNameWrap" class="pt-2 border-t border-black/10">
                      <label for="meetGreetNameInput" class="block text-xs font-bold text-slate-700 mb-1">
                        Name for Meet &amp; Greet Sign *
                      </label>
                      <input
                        id="meetGreetNameInput"
                        name="meet_greet_name"
                        type="text"
                        required
                        placeholder="e.g. Mr. John Smith / Acme Corp"
                        class="suite-underline-input !text-sm !py-2 font-medium text-slate-900 bg-transparent"
                        value="<?= htmlspecialchars($meetGreetName) ?>"
                      >
                    </div>
                  </div>
                </div>

              <?php elseif ($chauffeurType === 'hotel'): ?>
                <div class="space-y-4">
                  <div class="suite-field">
                    <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Hotel Name *</label>
                    <input name="hotel_name" type="text" required placeholder="e.g. The Savoy, The Ritz, Claridge's..." class="suite-underline-input !text-base sm:!text-lg !py-2.5 font-medium text-slate-900" value="<?= htmlspecialchars($hotelName) ?>">
                  </div>
                  <div class="suite-field relative js-loc-picker">
                    <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Pick-up Address *</label>
                    <div class="relative flex items-center">
                      <input name="pickup" type="text" autocomplete="off" required placeholder="Hotel entrance or meeting point" class="js-loc-input suite-underline-input !text-base sm:!text-lg !py-2.5 !pr-10 font-medium text-slate-900" value="<?= htmlspecialchars($pickupStation) ?>">
                      <button type="button" aria-label="Show supported London locations" class="js-loc-toggle absolute right-1 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-black/5 transition cursor-pointer">
                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                      </button>
                    </div>
                    <div class="js-loc-menu hidden absolute left-0 right-0 top-full mt-1.5 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-40 py-1"></div>
                  </div>
                  <div class="suite-field relative js-loc-picker">
                    <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Drop-off Destination *</label>
                    <div class="relative flex items-center">
                      <input name="return_location" type="text" autocomplete="off" required placeholder="City destination or airport" class="js-loc-input suite-underline-input !text-base sm:!text-lg !py-2.5 !pr-10 font-medium text-slate-900" value="<?= htmlspecialchars($returnLocation) ?>">
                      <button type="button" aria-label="Show supported London locations" class="js-loc-toggle absolute right-1 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-black/5 transition cursor-pointer">
                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                      </button>
                    </div>
                    <div class="js-loc-menu hidden absolute left-0 right-0 top-full mt-1.5 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-40 py-1"></div>
                  </div>
                </div>

              <?php elseif ($chauffeurType === 'daily'): ?>
                <div class="space-y-4">
                  <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs sm:text-sm text-emerald-900">
                    <strong>8-Hour Chauffeur Block:</strong> As-directed executive chauffeur at your disposal.
                  </div>
                  <div class="suite-field relative js-loc-picker">
                    <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Pick-up Location *</label>
                    <div class="relative flex items-center">
                      <input name="pickup" type="text" autocomplete="off" required placeholder="Address, hotel or headquarters" class="js-loc-input suite-underline-input !text-base sm:!text-lg !py-2.5 !pr-10 font-medium text-slate-900" value="<?= htmlspecialchars($pickupStation) ?>">
                      <button type="button" aria-label="Show supported London locations" class="js-loc-toggle absolute right-1 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-black/5 transition cursor-pointer">
                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                      </button>
                    </div>
                    <div class="js-loc-menu hidden absolute left-0 right-0 top-full mt-1.5 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-40 py-1"></div>
                  </div>
                  <div class="suite-field relative js-loc-picker">
                    <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Drop-off <span class="text-slate-400 font-normal">(Optional)</span></label>
                    <div class="relative flex items-center">
                      <input name="return_location" type="text" autocomplete="off" placeholder="Leave blank for as-directed service" class="js-loc-input suite-underline-input !text-base sm:!text-lg !py-2.5 !pr-10 font-medium text-slate-900" value="<?= htmlspecialchars($returnLocation) ?>">
                      <button type="button" aria-label="Show supported London locations" class="js-loc-toggle absolute right-1 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-black/5 transition cursor-pointer">
                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                      </button>
                    </div>
                    <div class="js-loc-menu hidden absolute left-0 right-0 top-full mt-1.5 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-40 py-1"></div>
                  </div>
                </div>

              <?php else: /* long_journey */ ?>
                <div class="space-y-4">
                  <div class="suite-field relative js-loc-picker">
                    <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Pick-up City / Address *</label>
                    <div class="relative flex items-center">
                      <input name="pickup" type="text" autocomplete="off" required placeholder="e.g. Central London, Heathrow..." class="js-loc-input suite-underline-input !text-base sm:!text-lg !py-2.5 !pr-10 font-medium text-slate-900" value="<?= htmlspecialchars($pickupStation) ?>">
                      <button type="button" aria-label="Show supported London locations" class="js-loc-toggle absolute right-1 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-black/5 transition cursor-pointer">
                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                      </button>
                    </div>
                    <div class="js-loc-menu hidden absolute left-0 right-0 top-full mt-1.5 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-40 py-1"></div>
                  </div>
                  <div class="suite-field relative js-loc-picker">
                    <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Destination City *</label>
                    <div class="relative flex items-center">
                      <input name="return_location" type="text" autocomplete="off" required placeholder="e.g. Oxford, Manchester, Edinburgh..." class="js-loc-input suite-underline-input !text-base sm:!text-lg !py-2.5 !pr-10 font-medium text-slate-900" value="<?= htmlspecialchars($returnLocation) ?>">
                      <button type="button" aria-label="Show supported London locations" class="js-loc-toggle absolute right-1 top-1/2 -translate-y-1/2 w-8 h-8 rounded-lg flex items-center justify-center text-slate-500 hover:text-slate-900 hover:bg-black/5 transition cursor-pointer">
                        <svg class="w-4 h-4 pointer-events-none" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7"/></svg>
                      </button>
                    </div>
                    <div class="js-loc-menu hidden absolute left-0 right-0 top-full mt-1.5 max-h-60 overflow-y-auto bg-white border border-slate-200 rounded-xl shadow-xl z-40 py-1"></div>
                  </div>
                  <div class="suite-field">
                    <label class="suite-field-label !text-xs sm:!text-sm !font-bold !text-slate-700 !mb-1.5">Trip Type</label>
                    <select name="trip_type" class="suite-underline-input !text-base !py-2.5 font-medium text-slate-900 bg-transparent">
                      <option value="one_way" <?= $tripType === 'one_way' ? 'selected' : '' ?>>One-Way</option>
                      <option value="round_trip" <?= $tripType === 'round_trip' ? 'selected' : '' ?>>Round Trip (×1.8)</option>
                    </select>
                  </div>
                </div>
              <?php endif; ?>
            </div>

            <!-- Step 2 Navigation Buttons -->
            <div class="pt-5 border-t border-black/10 flex items-center gap-3">
              <a href="booking.php?step=1&amp;<?= htmlspecialchars($scheduleQueryParams) ?>" class="h-12 px-5 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold text-sm inline-flex items-center justify-center gap-1.5 hover:bg-slate-50 transition whitespace-nowrap shrink-0 cursor-pointer">
                ← Back to Vehicles
              </a>
              <button type="submit" class="suite-cta-btn flex-1 h-12 !mt-0 px-6 rounded-xl font-bold text-sm inline-flex items-center justify-center gap-2 whitespace-nowrap cursor-pointer">
                <span>Continue to Payment</span>
                <span>→</span>
              </button>
            </div>
          </form>
        </section>
      </div>

    <?php elseif ($step === 3 && $selectedVehicle && $pricing): ?>
      <!-- ========================================================
           STEP 3: SECURE PAYMENT & FINAL CONFIRMATION
           ======================================================== -->
      <?php if (!empty($paymentFailed) && !empty($activeHoldBooking)): ?>
        <div class="mt-6 rounded-2xl border border-rose-300 bg-rose-50 px-5 py-4 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-sm" data-step3-hold-banner>
          <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
              <span class="px-2.5 py-0.5 rounded bg-rose-600 text-white font-mono text-[11px] font-bold uppercase tracking-wider">
                Payment Failed · Error 402
              </span>
              <span class="font-mono text-xs font-bold text-rose-900">
                Ref: <?= htmlspecialchars($activeHoldBooking['ref']) ?>
              </span>
            </div>
            <p class="text-sm font-semibold text-rose-950 leading-relaxed">
              Card authorization was declined. Your booking stays in Pending Payment — switch payment method or retry before the 10-minute hold expires.
            </p>
          </div>
          <div class="flex items-center gap-2 shrink-0 bg-amber-100 border border-amber-300 px-3.5 py-2 rounded-xl">
            <span class="text-[11px] font-mono font-bold uppercase tracking-wider text-amber-900">10m Hold</span>
            <span
              class="js-step3-hold-countdown font-mono text-sm sm:text-base font-black text-amber-950"
              data-locked-until-ts="<?= (int)$activeHoldBooking['lockedUntilTs'] ?>"
              data-server-now="<?= (int)($serverNowTs ?? time()) ?>"
            >
              10:00 remaining
            </span>
          </div>
        </div>
      <?php elseif (!empty($activeHoldBooking)): ?>
        <div class="mt-6 rounded-2xl border border-amber-300 bg-amber-50 px-5 py-4 flex flex-col md:flex-row md:items-center justify-between gap-4 shadow-sm" data-step3-hold-banner>
          <div class="space-y-1">
            <div class="flex flex-wrap items-center gap-2">
              <span class="px-2.5 py-0.5 rounded bg-amber-700 text-white font-mono text-[11px] font-bold uppercase tracking-wider">
                Vehicle Held · 10m Countdown
              </span>
              <span class="font-mono text-xs font-bold text-amber-950">
                Ref: <?= htmlspecialchars($activeHoldBooking['ref']) ?>
              </span>
            </div>
            <p class="text-sm font-medium text-amber-950 leading-relaxed">
              This vehicle is reserved for you for 10 minutes while you complete payment.
            </p>
          </div>
          <div class="flex items-center gap-2 shrink-0 bg-amber-900 text-amber-100 px-3.5 py-2 rounded-xl">
            <span class="text-[11px] font-mono font-bold uppercase tracking-wider text-amber-200">Time Left</span>
            <span
              class="js-step3-hold-countdown font-mono text-sm sm:text-base font-black"
              data-locked-until-ts="<?= (int)$activeHoldBooking['lockedUntilTs'] ?>"
              data-server-now="<?= (int)($serverNowTs ?? time()) ?>"
            >
              10:00 remaining
            </span>
          </div>
        </div>
      <?php endif; ?>

      <div id="checkoutStep3" class="suite-step-grid">
        <!-- Left: Order Manifest (Synchronized with Step 2 style) -->
        <section class="bg-[#141a18] text-white p-6 sm:p-8 flex flex-col justify-between">
          <div class="space-y-6">
            <div class="flex items-center justify-between border-b border-white/10 pb-4">
              <span class="text-xs sm:text-sm font-mono font-bold tracking-widest text-emerald-400 uppercase">ORDER SUMMARY</span>
              <span class="text-xs font-mono text-slate-300"><?= htmlspecialchars($serviceLabel) ?></span>
            </div>

            <div class="space-y-1.5">
              <h3 class="text-2xl sm:text-3xl font-serif text-white"><?= htmlspecialchars($selectedVehicle['name']) ?></h3>
              <p class="text-sm text-slate-400"><?= (int)$selectedVehicle['seats'] ?> Seats · Unlimited Mileage</p>
            </div>

            <?php
              $showGateRow = ($service === 'chauffeur' && $chauffeurType === 'airport' && $gate !== '');
              $showMeetGreetSignRow = ($service === 'chauffeur' && $chauffeurType === 'airport' && $meetGreet && $meetGreetName !== '');
              $showTripTypeRow = ($service === 'chauffeur' && $chauffeurType === 'long_journey');
              $hasExtraRow = ($showGateRow || $showMeetGreetSignRow || $showTripTypeRow);
            ?>
            <div class="bg-black/40 rounded-xl p-5 space-y-3.5 border border-white/10 text-sm">
              <div class="flex justify-between gap-4 border-b border-white/10 pb-3">
                <span class="text-slate-400 shrink-0">Pick-up</span>
                <strong class="text-white text-right"><?= htmlspecialchars($pickupStation) ?></strong>
              </div>
              <div class="flex justify-between gap-4 <?= $hasExtraRow ? 'border-b border-white/10 pb-3' : '' ?>">
                <span class="text-slate-400 shrink-0"><?= $service === 'chauffeur' ? 'Drop-off' : 'Return' ?></span>
                <strong class="text-white text-right"><?= htmlspecialchars($effectiveReturnLocation) ?></strong>
              </div>
              <?php if ($showGateRow): ?>
                <div class="flex justify-between gap-4">
                  <span class="text-slate-400 shrink-0">Gate</span>
                  <strong class="text-white text-right"><?= htmlspecialchars($gate) ?></strong>
                </div>
              <?php endif; ?>
              <?php if ($showMeetGreetSignRow): ?>
                <div class="flex justify-between gap-4">
                  <span class="text-slate-400 shrink-0">Meet &amp; Greet Sign</span>
                  <strong class="text-white text-right"><?= htmlspecialchars($meetGreetName) ?></strong>
                </div>
              <?php endif; ?>
              <?php if ($showTripTypeRow): ?>
                <div class="flex justify-between gap-4">
                  <span class="text-slate-400 shrink-0">Trip Type</span>
                  <strong class="text-white text-right"><?= $tripType === 'round_trip' ? 'Round Trip' : 'One-Way' ?></strong>
                </div>
              <?php endif; ?>
            </div>
          </div>

          <div class="pt-5 border-t border-white/10 text-xs sm:text-sm text-emerald-400 font-mono">
            ✓ Free cancellation up to 24h prior to pick-up
          </div>
        </section>

        <!-- Right: Payment & Confirm (Synchronized with Step 2 style) -->
        <aside class="suite-concierge-panel flex flex-col justify-between">
          <form id="step3PaymentForm" action="booking.php" method="POST" class="h-full flex flex-col justify-between gap-6">
            <input type="hidden" name="action" value="process_payment">
            <input type="hidden" name="payment_outcome" id="step3PaymentOutcomeInput" value="success">
            <?php if (!empty($activeHoldBooking)): ?>
              <input type="hidden" name="hold_ref" value="<?= htmlspecialchars($activeHoldBooking['ref']) ?>">
            <?php endif; ?>
            <input type="hidden" name="service" value="<?= htmlspecialchars($service) ?>">
            <input type="hidden" name="chauffeur_type" value="<?= htmlspecialchars($chauffeurType) ?>">
            <input type="hidden" name="car_id" value="<?= htmlspecialchars($selectedVehicle['id']) ?>">
            <input type="hidden" name="veh_name" value="<?= htmlspecialchars($selectedVehicle['name']) ?>">
            <input type="hidden" name="pickup" value="<?= htmlspecialchars($pickupStation) ?>">
            <input type="hidden" name="return_location" value="<?= htmlspecialchars($returnLocation) ?>">
            <input type="hidden" name="airport" value="<?= htmlspecialchars($airport) ?>">
            <input type="hidden" name="terminal" value="<?= htmlspecialchars($terminal) ?>">
            <input type="hidden" name="gate" value="<?= htmlspecialchars($gate) ?>">
            <input type="hidden" name="hotel_name" value="<?= htmlspecialchars($hotelName) ?>">
            <input type="hidden" name="trip_type" value="<?= htmlspecialchars($tripType) ?>">
            <?php if ($meetGreet): ?>
              <input type="hidden" name="meet_greet" value="1">
              <input type="hidden" name="meet_greet_name" value="<?= htmlspecialchars($meetGreetName) ?>">
            <?php endif; ?>
            <input type="hidden" name="pickup_date" value="<?= htmlspecialchars($pickupDate) ?>">
            <input type="hidden" name="pickup_time" value="<?= htmlspecialchars($pickupTime) ?>">
            <input type="hidden" name="return_date" value="<?= htmlspecialchars($returnDate) ?>">
            <input type="hidden" name="return_time" value="<?= htmlspecialchars($returnTime) ?>">
            <input type="hidden" name="first_name" value="<?= htmlspecialchars($driverFirstName) ?>">
            <input type="hidden" name="last_name" value="<?= htmlspecialchars($driverLastName) ?>">
            <?php if ($childSeatQty > 0): ?>
              <input type="hidden" name="addon_child_seat" value="<?= (int)$childSeatQty ?>">
            <?php endif; ?>
            <?php if ($extraDriver): ?>
              <input type="hidden" name="addon_extra_driver" value="1">
            <?php endif; ?>
            <input type="hidden" name="total_amount" value="<?= htmlspecialchars((string)$pricing['subtotal']) ?>">

            <div>
              <div class="flex items-center justify-between bg-[#141a18] text-white px-4 py-3 mb-6">
                <span class="text-xs sm:text-sm font-bold tracking-wider uppercase">SECURE PAYMENT</span>
                <span class="text-xs font-mono font-bold text-emerald-400">STEP 3 OF 3</span>
              </div>

              <!-- Price Breakdown -->
              <div class="space-y-3.5 text-sm sm:text-base">
                <div class="flex items-center justify-between text-slate-700">
                  <span>Vehicle Rate (<?= $hoursText ?>h × £<?= number_format($pricing['hourlyRate'], 2) ?>)</span>
                  <strong class="font-mono text-slate-900">£<?= number_format($pricing['baseFare'], 2) ?></strong>
                </div>
                <?php if (!empty($pricing['addonItems'])): ?>
                  <?php foreach ($pricing['addonItems'] as $addonItem): ?>
                    <div class="flex items-start justify-between gap-3 text-slate-700">
                      <div>
                        <span>
                          <?= htmlspecialchars($addonItem['label']) ?>
                          <?php if ((int)($addonItem['qty'] ?? 1) > 1): ?>
                            <span class="font-mono text-xs text-slate-500">× <?= (int)$addonItem['qty'] ?></span>
                          <?php endif; ?>
                        </span>
                        <?php if (!empty($addonItem['meta'])): ?>
                          <span class="block text-xs text-slate-500"><?= htmlspecialchars($addonItem['meta']) ?></span>
                        <?php endif; ?>
                      </div>
                      <strong class="font-mono text-slate-900 shrink-0">£<?= number_format((float)$addonItem['total_price'], 2) ?></strong>
                    </div>
                  <?php endforeach; ?>
                <?php elseif ($pricing['addonsTotal'] > 0): ?>
                  <div class="flex items-center justify-between text-slate-700">
                    <span>Add-ons / Meet &amp; Greet</span>
                    <strong class="font-mono text-slate-900">£<?= number_format($pricing['addonsTotal'], 2) ?></strong>
                  </div>
                <?php endif; ?>
                <?php if (!empty($applyOnlineDiscount)): ?>
                  <div class="flex items-center justify-between text-emerald-700 font-medium">
                    <span>15% Online Discount</span>
                    <strong class="font-mono">-£<?= number_format($pricing['discount'], 2) ?></strong>
                  </div>
                <?php else: ?>
                  <div class="flex items-center justify-between text-amber-800 font-medium">
                    <span>Standard Gross Tariff (Call Centre)</span>
                    <strong class="font-mono text-xs uppercase tracking-wider">No 15% Online Discount</strong>
                  </div>
                <?php endif; ?>
                <div class="flex items-center justify-between text-slate-700 pb-4 border-b border-black/10">
                  <span>VAT (20%)</span>
                  <strong class="font-mono text-slate-900">£<?= number_format($pricing['vat'], 2) ?></strong>
                </div>
                <div class="flex items-baseline justify-between pt-2">
                  <div>
                    <span class="text-lg font-bold text-slate-900">Total</span>
                    <span class="text-xs font-mono text-slate-500 ml-1">INCL. VAT</span>
                  </div>
                  <strong class="text-2xl sm:text-3xl font-mono font-extrabold text-slate-900">£<?= number_format($pricing['totalPayable'], 2) ?></strong>
                </div>
              </div>

              <?php if (!empty($isCallCentreMode)): ?>
                <!-- Call Centre Phone Booking Payment Method (US-12b) -->
                <?php
                  $ccPayValue = 'pay_at_pickup';
                  $ccPayLabel = 'Pay at Pickup';
                ?>
                <div class="mt-6 pt-5 border-t border-black/10">
                  <p class="text-xs font-bold uppercase tracking-wider text-[#101513] mb-3 font-mono">Payment Method (Call Centre)</p>
                  <label class="block select-none">
                    <input type="radio" name="payment_method" value="<?= htmlspecialchars($ccPayValue) ?>" checked class="sr-only">
                    <div class="p-4 rounded-xl bg-emerald-50/80 border-2 border-emerald-700 flex items-center justify-between">
                      <div>
                        <span class="block text-sm font-extrabold text-slate-900"><?= htmlspecialchars($ccPayLabel) ?></span>
                        <span class="block text-xs text-slate-600 mt-0.5">
                          Booking is confirmed immediately. Paid to the driver or staff member at pickup.
                        </span>
                      </div>
                      <span class="px-2.5 py-1 rounded bg-emerald-700 text-white font-mono text-[10px] font-bold uppercase">
                        CONFIRMED
                      </span>
                    </div>
                  </label>
                </div>
              <?php else: ?>
                <!-- Payment Method (VISA / PayPal - Last 4 digits) -->
                <div class="mt-6 pt-5 border-t border-black/10">
                  <p class="text-xs font-bold uppercase tracking-wider text-[#101513] mb-3 font-mono">Payment Method</p>
                  <div class="grid grid-cols-2 gap-3">
                    <label class="cursor-pointer select-none">
                      <input type="radio" name="payment_method" value="visa" checked class="peer sr-only">
                      <div class="p-3.5 rounded-xl bg-[#f4f1ea] border-2 border-transparent peer-checked:border-emerald-700 peer-checked:bg-emerald-50/70 hover:border-black/20 transition flex items-center justify-between">
                        <div>
                          <span class="block text-sm font-extrabold text-slate-900">VISA</span>
                          <span class="block text-xs font-mono text-slate-600 mt-0.5">•••• 4242</span>
                        </div>
                        <span class="w-4 h-4 rounded-full border-2 border-slate-400 flex items-center justify-center"></span>
                      </div>
                    </label>

                    <label class="cursor-pointer select-none">
                      <input type="radio" name="payment_method" value="paypal" class="peer sr-only">
                      <div class="p-3.5 rounded-xl bg-[#f4f1ea] border-2 border-transparent peer-checked:border-emerald-700 peer-checked:bg-emerald-50/70 hover:border-black/20 transition flex items-center justify-between">
                        <div>
                          <span class="block text-sm font-extrabold text-slate-900">PayPal</span>
                          <span class="block text-xs font-mono text-slate-600 mt-0.5">•••• 9012</span>
                        </div>
                        <span class="w-4 h-4 rounded-full border-2 border-slate-400 flex items-center justify-center"></span>
                      </div>
                    </label>
                  </div>
                </div>
              <?php endif; ?>
            </div>

            <!-- Action -->
            <div class="pt-5 border-t border-black/10 space-y-2.5">
              <div class="flex items-center gap-3">
                <?php if (!empty($isCallCentreMode)): ?>
                  <a href="booking.php?step=2&amp;<?= htmlspecialchars($scheduleQueryParams . $carParam . $addonParam) ?>" class="h-12 px-5 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold text-sm inline-flex items-center justify-center gap-1.5 hover:bg-slate-50 transition whitespace-nowrap shrink-0 cursor-pointer">
                    ← Back
                  </a>
                  <button type="submit" name="payment_outcome" value="success" class="js-step3-retry-btn suite-cta-btn flex-1 h-12 !mt-0 px-6 rounded-xl font-bold text-sm inline-flex items-center justify-center gap-2 whitespace-nowrap cursor-pointer">
                    <span>Confirm Phone Booking</span>
                    <span class="font-mono">£<?= number_format($pricing['totalPayable'], 2) ?></span>
                    <span>→</span>
                  </button>
                <?php elseif (!empty($paymentFailed) && !empty($activeHoldBooking)): ?>
                  <a href="activities.php?pending_payment=1&amp;ref=<?= urlencode($activeHoldBooking['ref']) ?>" class="h-12 px-4 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold text-xs sm:text-sm inline-flex items-center justify-center gap-1.5 hover:bg-slate-50 transition whitespace-nowrap shrink-0 cursor-pointer">
                    View in My Bookings
                  </a>
                  <button type="submit" name="payment_outcome" value="success" class="js-step3-retry-btn suite-cta-btn flex-1 h-12 !mt-0 px-6 rounded-xl font-bold text-sm inline-flex items-center justify-center gap-2 whitespace-nowrap cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                    <span>Retry Payment</span>
                    <span class="font-mono">£<?= number_format($pricing['totalPayable'], 2) ?></span>
                    <span>→</span>
                  </button>
                <?php else: ?>
                  <a href="booking.php?step=2&amp;<?= htmlspecialchars($scheduleQueryParams . $carParam . $addonParam) ?>" class="h-12 px-5 rounded-xl border border-slate-300 bg-white text-slate-700 font-bold text-sm inline-flex items-center justify-center gap-1.5 hover:bg-slate-50 transition whitespace-nowrap shrink-0 cursor-pointer">
                    ← Back
                  </a>
                  <button type="submit" name="payment_outcome" value="success" class="js-step3-retry-btn suite-cta-btn flex-1 h-12 !mt-0 px-6 rounded-xl font-bold text-sm inline-flex items-center justify-center gap-2 whitespace-nowrap cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed">
                    <span>Confirm &amp; Pay</span>
                    <span class="font-mono">£<?= number_format($pricing['totalPayable'], 2) ?></span>
                    <span>→</span>
                  </button>
                <?php endif; ?>
              </div>
            </div>
          </form>
        </aside>
      </div>

      <!-- Processing Payment Overlay (US-17a AC5/AC6 & US-17b AC5) -->
      <div id="paymentProcessingOverlay" class="hidden fixed inset-0 z-50 bg-black/70 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="processingTitle">
        <div class="w-full max-w-md rounded-2xl bg-[#141a18] text-white border border-white/15 shadow-2xl p-7 text-center space-y-5">
          <div class="w-14 h-14 mx-auto rounded-full border-4 border-emerald-500/25 border-t-emerald-400 animate-spin" aria-hidden="true"></div>
          <div class="space-y-1.5">
            <p class="text-[11px] font-mono uppercase tracking-widest text-emerald-400 font-bold">Secure Gateway</p>
            <h3 id="processingTitle" class="text-xl sm:text-2xl font-serif text-white">Processing Payment...</h3>
            <p id="processingMethodLabel" class="text-sm text-slate-300">
              Authorising transaction with your selected payment method.
            </p>
          </div>
          <div class="rounded-xl bg-black/40 border border-white/10 px-4 py-3 flex items-center justify-between text-sm">
            <span class="text-slate-400">Amount</span>
            <strong class="font-mono text-lg text-emerald-400">£<?= number_format($pricing['totalPayable'], 2) ?></strong>
          </div>
          <p class="text-xs text-slate-400">
            Please do not close or refresh this window while we confirm your booking.
          </p>
        </div>
      </div>

    <?php endif; ?>

  </div>

  <script>
    const filterForm = document.getElementById('bookingInlineFilterForm');
    const inlineCarSize = document.getElementById('inlineCarSize');
    const inlineSort = document.getElementById('inlineSort');

    if (filterForm && inlineCarSize) {
      inlineCarSize.addEventListener('change', function () {
        filterForm.submit();
      });
    }

    if (filterForm && inlineSort) {
      inlineSort.addEventListener('change', function () {
        filterForm.submit();
      });
    }

    // Đồng hồ đếm ngược 10 phút ngay tại màn hình Payment Failed (Step 3)
    const step3HoldEl = document.querySelector('.js-step3-hold-countdown');
    if (step3HoldEl) {
      const step3OpenMs = Date.now();
      const lockedUntilTs = parseInt(step3HoldEl.dataset.lockedUntilTs || '0', 10);
      const serverNowTs = parseInt(step3HoldEl.dataset.serverNow || '0', 10);

      function updateStep3Timer() {
        const elapsedSec = Math.floor((Date.now() - step3OpenMs) / 1000);
        let remaining = lockedUntilTs - (serverNowTs + elapsedSec);
        if (remaining <= 0) {
          step3HoldEl.textContent = '00:00 · Expired';
          const retryBtn = document.querySelector('.js-step3-retry-btn');
          if (retryBtn) {
            retryBtn.disabled = true;
            retryBtn.textContent = 'Hold Expired';
          }
          return;
        }
        const m = Math.floor(remaining / 60);
        const s = remaining % 60;
        const mm = m < 10 ? '0' + m : '' + m;
        const ss = s < 10 ? '0' + s : '' + s;
        step3HoldEl.textContent = mm + ':' + ss + ' remaining';
      }

      updateStep3Timer();
      setInterval(updateStep3Timer, 1000);
    }

    // Custom clickable location dropdown + live keyword filtering (replaces native datalist)
    const londonLocations = <?= json_encode(array_values($supportedLocations ?? []), JSON_UNESCAPED_UNICODE) ?>;
    const locPickers = document.querySelectorAll('.js-loc-picker');

    function closeAllLocMenus(exceptMenu) {
      locPickers.forEach(function (picker) {
        const menu = picker.querySelector('.js-loc-menu');
        if (menu && menu !== exceptMenu) {
          menu.classList.add('hidden');
        }
      });
    }

    locPickers.forEach(function (picker) {
      const input = picker.querySelector('.js-loc-input');
      const toggleBtn = picker.querySelector('.js-loc-toggle');
      const menu = picker.querySelector('.js-loc-menu');
      if (!input || !menu) return;

      function renderLocMenu(filterText) {
        const q = (filterText || '').trim().toLowerCase();
        const matches = londonLocations.filter(function (loc) {
          if (!q) return true;
          const label = (loc.label || '').toLowerCase();
          const keywords = (loc.keywords || '').toLowerCase();
          return label.includes(q) || keywords.includes(q);
        });

        menu.innerHTML = '';
        if (matches.length === 0) {
          const emptyEl = document.createElement('div');
          emptyEl.className = 'px-4 py-2.5 text-xs text-slate-500';
          emptyEl.textContent = 'No matching London location found.';
          menu.appendChild(emptyEl);
          return;
        }

        matches.forEach(function (loc) {
          const itemBtn = document.createElement('button');
          itemBtn.type = 'button';
          itemBtn.className = 'w-full text-left px-4 py-2.5 text-sm font-medium text-slate-800 hover:bg-emerald-50 hover:text-emerald-900 transition cursor-pointer flex items-center justify-between gap-2';
          itemBtn.textContent = loc.label;
          itemBtn.addEventListener('mousedown', function (e) {
            e.preventDefault();
            input.value = loc.label;
            menu.classList.add('hidden');
          });
          menu.appendChild(itemBtn);
        });
      }

      if (toggleBtn) {
        toggleBtn.addEventListener('click', function (e) {
          e.stopPropagation();
          const isHidden = menu.classList.contains('hidden');
          closeAllLocMenus(menu);
          if (isHidden) {
            renderLocMenu('');
            menu.classList.remove('hidden');
            input.focus();
          } else {
            menu.classList.add('hidden');
          }
        });
      }

      input.addEventListener('focus', function () {
        closeAllLocMenus(menu);
        renderLocMenu(input.value);
        menu.classList.remove('hidden');
      });

      input.addEventListener('input', function () {
        renderLocMenu(input.value);
        menu.classList.remove('hidden');
      });
    });

    document.addEventListener('click', function (e) {
      if (!e.target.closest('.js-loc-picker')) {
        closeAllLocMenus(null);
      }
    });

    // Processing Payment screen & double-submit protection (Step 3)
    const step3Form = document.getElementById('step3PaymentForm');
    const processingOverlay = document.getElementById('paymentProcessingOverlay');
    const processingTitle = document.getElementById('processingTitle');
    const processingMethodLabel = document.getElementById('processingMethodLabel');
    const outcomeInput = document.getElementById('step3PaymentOutcomeInput');

    if (step3Form && processingOverlay) {
      let isSubmittingPayment = false;
      let clickedOutcome = 'success';

      step3Form.querySelectorAll('button[type="submit"][name="payment_outcome"]').forEach(function (btn) {
        btn.addEventListener('click', function () {
          clickedOutcome = btn.value || 'success';
        });
      });

      step3Form.addEventListener('submit', function (e) {
        if (isSubmittingPayment) {
          e.preventDefault();
          return;
        }
        e.preventDefault();
        isSubmittingPayment = true;

        if (outcomeInput) {
          outcomeInput.value = clickedOutcome;
        }

        const selectedMethod = step3Form.querySelector('input[name="payment_method"]:checked');
        const methodVal = selectedMethod ? selectedMethod.value : 'visa';

        if (processingTitle && processingMethodLabel) {
          if (methodVal === 'paypal') {
            processingTitle.textContent = 'Connecting to PayPal...';
            processingMethodLabel.textContent = 'Authorising your PayPal payment and verifying vehicle availability.';
          } else {
            processingTitle.textContent = 'Processing VISA Check...';
            processingMethodLabel.textContent = 'Verifying 3-D Secure card authorisation and vehicle availability.';
          }
        }

        step3Form.querySelectorAll('button[type="submit"]').forEach(function (btn) {
          btn.disabled = true;
          btn.classList.add('opacity-60', 'cursor-not-allowed');
        });

        processingOverlay.classList.remove('hidden');

        setTimeout(function () {
          step3Form.submit();
        }, 2500);
      });
    }

    // Meet & Greet required sign name toggle (Step 2)
    const meetGreetCheckbox = document.getElementById('meetGreetCheckbox');
    const meetGreetNameWrap = document.getElementById('meetGreetNameWrap');
    const meetGreetNameInput = document.getElementById('meetGreetNameInput');
    if (meetGreetCheckbox && meetGreetNameWrap && meetGreetNameInput) {
      const syncMeetGreetField = function () {
        const active = meetGreetCheckbox.checked;
        meetGreetNameWrap.classList.toggle('hidden', !active);
        meetGreetNameInput.required = active;
        meetGreetNameInput.disabled = !active;
      };
      syncMeetGreetField();
      meetGreetCheckbox.addEventListener('change', syncMeetGreetField);
    }
  </script>
</body>
</html>
