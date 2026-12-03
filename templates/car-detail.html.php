<?php
$hasSchedule = !empty($schedule['valid']);
$pickupDisplay = $hasSchedule ? $schedule['pickupDisplay'] : ($pickupDate . ' ' . $pickupTime);
$returnDisplay = $hasSchedule ? $schedule['returnDisplay'] : ($returnDate . ' ' . $returnTime);
$durationStr = $hasSchedule ? $schedule['durationLabel'] : ($schedule['error'] ?: 'Invalid Schedule');
$rentalHoursVal = isset($rentalHours) ? (float)$rentalHours : 3.0;
if ($rentalHoursVal == (int)$rentalHoursVal) {
    $hoursText = (string)(int)$rentalHoursVal;
} else {
    $hoursText = (string)$rentalHoursVal;
}

$isChauffeur = ($service ?? 'self_drive') === 'chauffeur';
$fuelLabel = !empty($car['fuelType']) ? $car['fuelType'] : (($car['category'] ?? '') === 'ev' ? '100% Electric' : 'Hybrid / Petrol');
$transmissionLabel = !empty($car['transmission']) ? $car['transmission'] : 'Automatic';
$assignedDriver = $car['driver'] ?? null;
$amenitiesList = !empty($car['amenities']) ? $car['amenities'] : (
    $isChauffeur
        ? ['TFL PHV Chauffeur', 'Fuel & Congestion Included', 'Flight Tracking', '45m Free Airport Wait']
        : ['Unlimited UK Mileage', '24/7 Roadside Recovery', 'DVLA Licence Verification']
);
if (($fromPage ?? '') === 'home') {
    $backUrl = 'hero-ev.php?' . $scheduleQueryParams;
    $backLabel = 'Back to Home';
} else {
    $backUrl = 'booking.php?step=1&' . $scheduleQueryParams;
    $backLabel = 'Back to Available Vehicles';
}
$bookUrl = 'booking.php?step=2&car_id=' . urlencode($car['id']) . '&' . $scheduleQueryParams;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($car['name']) ?> — Vehicle Details | ECAR</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/ecar-favicon.svg">

  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>

  <!-- Google Fonts -->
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
              black: '#11161B',
              slate: '#1B252C'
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

  <link rel="stylesheet" href="assets/CSS/style.css">
</head>
<body class="bg-[#F4F1EA] text-[#101513] min-h-screen">

  <div class="max-w-[1200px] mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-8 space-y-6">

    <!-- Top Back Navigation -->
    <div class="flex items-center justify-between gap-4">
      <a href="<?= htmlspecialchars($backUrl) ?>" class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-slate-700 hover:text-emerald-800 transition">
        <span>←</span>
        <span><?= htmlspecialchars($backLabel) ?></span>
      </a>
      <span class="text-xs font-mono text-slate-500 uppercase">
        <?= htmlspecialchars($car['classCode']) ?> · <?= htmlspecialchars($car['category']) ?>
      </span>
    </div>

    <!-- Main 2-Column Content (Left: Photo + Info, Right: Booking Box) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

      <!-- LEFT COLUMN: Vehicle Photo & Basic Information -->
      <div class="lg:col-span-7 space-y-6">

        <!-- Vehicle Hero Photo (16:10 ratio so full car stays framed) -->
        <div class="relative aspect-[16/10] rounded-2xl overflow-hidden bg-slate-200 border border-black/10 shadow-sm">
          <img
            src="<?= htmlspecialchars($car['image']) ?>"
            alt="<?= htmlspecialchars($car['name']) ?>"
            class="w-full h-full object-cover object-[center_65%]"
          >
          <div class="absolute top-4 left-4 flex items-center gap-2">
            <?php if ($isAvailable): ?>
              <span class="px-3 py-1 rounded-full bg-black/75 text-emerald-400 text-[11px] font-mono font-bold">
                ● AVAILABLE
              </span>
            <?php else: ?>
              <span class="px-3 py-1 rounded-full bg-red-600/90 text-white text-[11px] font-mono font-bold">
                UNAVAILABLE FOR SELECTED DATES
              </span>
            <?php endif; ?>

            <?php if (!empty($car['classBadge'])): ?>
              <span class="px-3 py-1 rounded-full bg-white/95 text-[#101513] text-[11px] font-bold shadow-xs">
                <?= htmlspecialchars($car['classBadge']) ?>
              </span>
            <?php endif; ?>
            <span class="px-3 py-1 rounded-full bg-amber-50/95 text-amber-900 border border-amber-200 text-[11px] font-mono font-bold shadow-xs">
              ★ <?= number_format((float)($car['rating'] ?? 4.80), 2) ?>
            </span>
          </div>
        </div>

        <!-- Title & Location -->
        <div>
          <p class="text-[11px] font-mono uppercase tracking-widest text-emerald-800 font-bold">
            <?= htmlspecialchars($car['classCode']) ?> · <?= $isChauffeur ? htmlspecialchars($serviceLabel ?? 'Executive Chauffeur Drive') : 'Self-Drive Rental' ?>
          </p>
          <h1 class="text-2xl sm:text-3xl font-serif font-bold text-slate-900">
            <?= htmlspecialchars($car['name']) ?>
          </h1>
          <p class="text-xs text-slate-500">
            <?= $isChauffeur ? 'Pick-up Location:' : 'Pick-up Station:' ?>
            <strong class="text-slate-700"><?= $pickupStation !== '' ? htmlspecialchars($pickupStation) : 'Select in Step 2' ?></strong>
            <?php if (!empty($car['registrationPlate'])): ?>
              · Reg: <strong class="font-mono text-slate-700"><?= htmlspecialchars($car['registrationPlate']) ?></strong>
            <?php endif; ?>
          </p>
        </div>

        <!-- Key Specs (4 items) -->
        <div>
          <h2 class="px-3 py-2 text-sm font-bold uppercase tracking-wider text-slate-900">Specifications</h2>
          <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <div class="p-3 rounded-xl bg-white border">
              <small class="block text-[11px] text-slate-500">Seats</small>
              <strong class="text-sm font-bold text-slate-900"><?= (int)$car['seats'] ?> Seats</strong>
            </div>
            <div class="p-3 rounded-xl bg-white border">
              <small class="block text-[11px] text-slate-500">Boot Space</small>
              <strong class="text-sm font-bold text-slate-900"><?= (int)($car['bootLitres'] ?? 500) ?> L</strong>
            </div>
            <div class="p-3 rounded-xl bg-white border">
              <small class="block text-[11px] text-slate-500">Fuel / Drive</small>
              <strong class="text-sm font-bold text-slate-900"><?= htmlspecialchars($fuelLabel) ?></strong>
            </div>
            <?php if ($isChauffeur): ?>
              <div class="p-3 rounded-xl bg-white border">
                <small class="block text-[11px] text-slate-500">Exterior</small>
                <strong class="text-sm font-bold text-slate-900"><?= htmlspecialchars($car['colour'] ?? 'Obsidian Black') ?></strong>
              </div>
            <?php else: ?>
              <div class="p-3 rounded-xl bg-white border">
                <small class="block text-[11px] text-slate-500">Transmission</small>
                <strong class="text-sm font-bold text-slate-900"><?= htmlspecialchars($transmissionLabel) ?></strong>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <?php if ($isChauffeur && $assignedDriver): ?>
          <!-- Assigned Chauffeur Card (Only for Hire with Driver) -->
          <div class="bg-white rounded-2xl border border-emerald-200 p-6 space-y-4 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <div>
                <p class="text-[11px] font-mono uppercase tracking-widest text-emerald-800 font-bold">Assigned Chauffeur</p>
                <h2 class="text-lg font-serif font-bold text-slate-900"><?= htmlspecialchars($assignedDriver['fullName']) ?></h2>
              </div>
              <span class="px-3 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-mono font-bold">
                ★ <?= number_format((float)$assignedDriver['rating'], 2) ?> · TFL PHV
              </span>
            </div>
            <?php if (!empty($assignedDriver['bio'])): ?>
              <p class="text-sm text-slate-600 leading-relaxed"><?= htmlspecialchars($assignedDriver['bio']) ?></p>
            <?php endif; ?>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-2 border-t border-slate-100 text-xs">
              <div>
                <span class="text-slate-400 block">TFL Badge</span>
                <strong class="font-mono text-slate-800"><?= htmlspecialchars($assignedDriver['tflBadgeNo']) ?></strong>
              </div>
              <div>
                <span class="text-slate-400 block">Experience</span>
                <strong class="text-slate-800"><?= (int)$assignedDriver['experienceYears'] ?>+ Years</strong>
              </div>
              <div>
                <span class="text-slate-400 block">Languages</span>
                <strong class="text-slate-800"><?= htmlspecialchars($assignedDriver['languages']) ?></strong>
              </div>
            </div>
          </div>
        <?php endif; ?>

        <!-- Description -->
        <div>
          <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">Overview</h2>
          <p class="text-sm text-slate-600 leading-relaxed">
            <?= htmlspecialchars($car['desc']) ?>
          </p>
        </div>

        <!-- Included Features -->
        <div class="bg-white rounded-2xl border border-black/10 p-6 space-y-3 shadow-xs">
          <h2 class="text-sm font-bold uppercase tracking-wider text-slate-900">
            <?= $isChauffeur ? 'Included with Chauffeur Service' : 'Included with Self-Drive Rental' ?>
          </h2>
          <ul class="space-y-2 text-sm text-slate-700">
            <?php foreach ($amenitiesList as $amenity): ?>
              <li class="flex items-center gap-2">
                <span class="text-emerald-700 font-bold">✓</span>
                <span><?= htmlspecialchars($amenity) ?></span>
              </li>
            <?php endforeach; ?>
            <li class="flex items-center gap-2">
              <span class="text-emerald-700 font-bold">✓</span>
              <span><?= $isChauffeur ? 'Free 24h amendment & cancellation' : 'DVLA licence verification & free 24h cancellation' ?></span>
            </li>
          </ul>
        </div>

      </div>

      <!-- RIGHT COLUMN: Booking Summary Card (Sticky) -->
      <aside class="lg:col-span-5 bg-white rounded-2xl border border-black/10 p-6 space-y-5 shadow-md lg:sticky lg:top-6">

        <!-- Price Header -->
        <div class="flex items-baseline justify-between border-b border-slate-100 pb-4">
          <div>
            <span class="text-xs text-slate-500 block"><?= $isChauffeur ? 'Chauffeur Hourly Rate' : 'Hourly Rate' ?></span>
            <div class="flex items-baseline gap-1">
              <strong class="text-3xl font-mono font-extrabold text-emerald-700">£<?= number_format($pricing['hourlyRate'], 2) ?></strong>
              <span class="text-xs text-slate-500 font-medium">/hr</span>
            </div>
          </div>
        </div>

        <!-- Selected Schedule Box -->
        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4 space-y-3 text-xs">
          <div class="grid grid-cols-2 gap-3">
            <div>
              <span class="text-slate-400 uppercase font-mono text-[10px] block">Pick-up</span>
              <strong class="text-slate-900 font-mono"><?= htmlspecialchars($pickupDisplay) ?></strong>
            </div>
            <div>
              <span class="text-slate-400 uppercase font-mono text-[10px] block"><?= $isChauffeur ? 'Drop-off / End' : 'Return' ?></span>
              <strong class="text-slate-900 font-mono"><?= htmlspecialchars($returnDisplay) ?></strong>
            </div>
          </div>
          <div class="pt-2 border-t border-slate-200 flex items-center justify-between">
            <span class="text-slate-500">Duration: <strong class="text-slate-900"><?= htmlspecialchars($durationStr) ?></strong></span>
            <a href="hero-ev.php" class="text-emerald-800 font-bold hover:underline">Edit</a>
          </div>
        </div>

        <!-- Price Breakdown -->
        <div class="space-y-2.5 text-sm border-t border-slate-100 pt-4">
          <div class="flex justify-between text-slate-600">
            <span>Rental Fare (<?= $hoursText ?>h × £<?= number_format($pricing['hourlyRate'], 2) ?>)</span>
            <strong class="font-mono text-slate-900">£<?= number_format($pricing['baseFare'], 2) ?></strong>
          </div>
          <div class="flex justify-between text-slate-600">
            <span>VAT (20%)</span>
            <strong class="font-mono text-slate-900">£<?= number_format($pricing['vat'], 2) ?></strong>
          </div>
          <div class="flex justify-between items-baseline border-t border-slate-200 pt-3 text-base">
            <span class="font-bold text-slate-900">Estimated Total</span>
            <strong class="text-xl font-mono font-extrabold text-slate-900">£<?= number_format($pricing['totalPayable'], 2) ?></strong>
          </div>
        </div>

        <!-- CTA Button -->
        <?php if ($isAvailable): ?>
          <a
            href="<?= htmlspecialchars($bookUrl) ?>"
            class="w-full py-3.5 px-5 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-bold text-sm flex items-center justify-center gap-2 transition shadow-md"
          >
            <span><?= $isChauffeur ? 'Book with Chauffeur' : 'Rent This Vehicle' ?></span>
            <span>→</span>
          </a>
        <?php else: ?>
          <a
            href="hero-ev.php"
            class="w-full py-3.5 px-5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-sm flex items-center justify-center gap-2 transition"
          >
            <span>← Choose Another Date</span>
          </a>
        <?php endif; ?>

      </aside>

    </div>

  </div>

</body>
</html>
