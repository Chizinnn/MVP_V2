<?php
$currentFilter = $_GET['filter'] ?? 'ALL';
$activeCount = 0;
$totalCount = count($bookings ?? []);
foreach ($bookings ?? [] as $b) {
  if (($b['status'] ?? '') !== 'CANCELLED') {
    $activeCount++;
  }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Executive Activities & Bookings | ECAR London</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/ecar-favicon.svg">
  
  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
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
              darkSlate: '#1B252C',
              border: '#D8DCE1'
            }
          },
          fontFamily: {
            sans: ['Inter', 'Manrope', 'system-ui', 'sans-serif'],
            serif: ['Playfair Display', 'Georgia', 'serif'],
            mono: ['JetBrains Mono', 'monospace']
          }
        }
      }
    }
  </script>

  <!-- Google Fonts & External CSS -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800;900&family=Manrope:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/CSS/style.css" />
</head>
<body class="min-h-screen flex flex-col antialiased bg-[#F8F6F0] text-[#101513]">

  <!-- ========================================================
       AUREN LUXURY EXECUTIVE HEADER (FIGMA IMPORT)
       ======================================================== -->
  <header class="auren-header-glass text-white sticky top-0 z-40 shadow-2xl transition-all">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-8 h-20 flex items-center justify-between gap-4">
      
      <!-- Brand Logo -->
      <div class="flex items-center gap-3 shrink-0">
        <a href="hero-ev.php" class="flex items-center gap-3 group text-white">
          <div class="brand-mark border-white/80 group-hover:border-emerald-400 transition-colors">
            <span class="font-bold">E</span>
          </div>
          <span class="text-xs sm:text-sm font-black tracking-[0.28em] text-white">ECAR</span>
        </a>
      </div>

      <!-- Navigation links -->
      <nav class="hidden md:flex items-center gap-8 text-xs font-semibold tracking-wider text-slate-300">
        <a href="hero-ev.php" class="hover:text-white transition-colors">Car Rental</a>
        <a href="chauffeur.php" class="hover:text-white transition-colors">Chauffeur Drive</a>
        <a href="search-cars.php" class="hover:text-white transition-colors">Our Vehicles</a>
        <a href="activities.php" class="text-white border-b-2 border-emerald-500 pb-1 font-bold">Activities & Bookings</a>
        <a href="hero-ev.php#reviewsSection" class="hover:text-white transition-colors">Why ECAR</a>
      </nav>

      <!-- Right Actions -->
      <div class="flex items-center gap-3 shrink-0">
        <a 
          href="hero-ev.php#special-offer"
          class="hidden sm:flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-950/80 border border-emerald-500/40 text-emerald-300 font-mono text-[11px] font-bold hover:bg-emerald-900 transition-all cursor-pointer"
        >
          <span>Offer</span>
          <span class="text-white">-15%</span>
        </a>
        <a 
          href="hero-ev.php#signin"
          class="px-4 py-1.5 rounded-full bg-white hover:bg-slate-100 text-slate-900 font-bold text-xs tracking-wider transition-all shadow-md shrink-0 cursor-pointer"
        >
          Sign In
        </a>
      </div>

    </div>
  </header>

  <!-- NOTIFICATION BANNER (ON SUCCESS OR CANCEL) -->
  <?php if (!empty($_GET['success'])): ?>
    <div class="bg-emerald-900 border-b border-emerald-700/80 text-white py-3 px-4 shadow-inner">
      <div class="max-w-[1280px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-3 text-xs sm:text-sm">
        <div class="flex items-center gap-3">
          <span class="px-2.5 py-1 rounded bg-emerald-800 border border-emerald-600 font-mono font-black text-[11px] uppercase tracking-wider text-emerald-200">
            Booking Confirmed
          </span>
          <span class="font-semibold text-slate-100">
            Your executive journey has been scheduled.
          </span>
        </div>
        <?php if (!empty($_GET['ref'])): ?>
          <span class="font-mono bg-slate-950/80 px-2.5 py-1 rounded border border-emerald-500/50 text-emerald-300 font-bold">
            Ref: <?= htmlspecialchars($_GET['ref']) ?>
          </span>
        <?php endif; ?>
      </div>
    </div>
  <?php elseif (!empty($_GET['cancelled'])): ?>
    <div class="bg-rose-900 border-b border-rose-700/80 text-white py-3 px-4 shadow-inner">
      <div class="max-w-[1280px] mx-auto flex items-center gap-3 text-xs sm:text-sm">
        <span class="px-2.5 py-1 rounded bg-rose-800 border border-rose-600 font-mono font-black text-[11px] uppercase tracking-wider text-rose-200">
          Booking Cancelled
        </span>
        <span class="font-semibold text-slate-100">
          Reservation has been cancelled successfully (US-13).
        </span>
      </div>
    </div>
  <?php endif; ?>

  <!-- MAIN ACTIVITIES CONTENT AREA -->
  <main class="flex-grow max-w-[1280px] w-full mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-8">
    
    <!-- Header Section -->
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 pb-6 border-b border-slate-300/80">
      <div class="space-y-2">
        <h1 class="text-3xl sm:text-4xl font-extrabold font-serif text-slate-900 tracking-tight">
          Executive Activities & Bookings
        </h1>
        <p class="text-xs sm:text-sm text-slate-600 max-w-2xl leading-relaxed">
          Monitor your active vehicle reservations and chauffeur status, download HMRC-compliant VAT receipts, or look up and manage guest bookings.
        </p>
      </div>

      <!-- Quick Stats -->
      <div class="flex items-center gap-3 shrink-0">
        <div class="bg-white border border-slate-200/90 rounded-xl px-4 py-2.5 shadow-sm text-center">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Active Bookings</span>
          <span class="font-serif font-black text-xl text-emerald-800"><?= $activeCount ?></span>
        </div>
        <div class="bg-white border border-slate-200/90 rounded-xl px-4 py-2.5 shadow-sm text-center">
          <span class="block text-[10px] font-bold uppercase tracking-wider text-slate-400">Total Recorded</span>
          <span class="font-serif font-black text-xl text-slate-800"><?= $totalCount ?></span>
        </div>
      </div>
    </div>

    <!-- GUEST BOOKING LOOKUP PANEL -->
    <div class="bg-white border border-slate-300/90 rounded-2xl p-5 sm:p-7 shadow-sm space-y-4">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100">
        <div>
          <h2 class="text-base sm:text-lg font-extrabold text-slate-900 tracking-tight flex items-center gap-2">
            <span>Find & Manage a Booking</span>
            <span class="text-[10px] font-mono font-bold uppercase px-2 py-0.5 rounded bg-emerald-50 text-emerald-800 border border-emerald-200">Guest & Self-Service</span>
          </h2>
          <p class="text-xs text-slate-500 mt-0.5">
            Booked as a guest, via phone, or on another device? Enter your Booking Reference to access and manage your reservation.
          </p>
        </div>
      </div>

      <form action="activities.php" method="GET" class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-1">
        <div class="sm:col-span-8 space-y-1">
          <label class="block text-xs font-bold text-slate-800">
            Booking Reference <span class="text-red-600">*</span>
          </label>
          <input 
            type="text" 
            name="ref" 
            value="<?= htmlspecialchars($_GET['ref'] ?? '') ?>"
            required 
            placeholder="e.g. PHC-88912 or LDN-27278" 
            class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs font-mono font-bold uppercase text-slate-900 placeholder-slate-400 focus:outline-none focus:border-emerald-600 focus:ring-1 focus:ring-emerald-600 transition"
          >
        </div>

        <div class="sm:col-span-4 flex items-end">
          <button 
            type="submit" 
            class="w-full py-2.5 px-4 rounded-xl bg-enterprise-green hover:bg-enterprise-greenDark text-white font-extrabold text-xs uppercase tracking-wider transition shadow-sm flex items-center justify-center gap-1.5 cursor-pointer"
          >
            <span>Find Booking</span>
            <span>→</span>
          </button>
        </div>
      </form>
    </div>

    <!-- Filter Tabs -->
    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-4">
      <div class="inline-flex p-1 bg-slate-200/80 rounded-xl text-xs font-bold text-slate-600">
        <a 
          href="activities.php?filter=ALL" 
          class="px-4 py-2 rounded-lg transition <?= $currentFilter === 'ALL' ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900' ?>"
        >
          All Activities
        </a>
        <a 
          href="activities.php?filter=UPCOMING" 
          class="px-4 py-2 rounded-lg transition <?= $currentFilter === 'UPCOMING' ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900' ?>"
        >
          Upcoming & Active
        </a>
        <a 
          href="activities.php?filter=COMPLETED" 
          class="px-4 py-2 rounded-lg transition <?= $currentFilter === 'COMPLETED' ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900' ?>"
        >
          Completed
        </a>
        <a 
          href="activities.php?filter=CANCELLED" 
          class="px-4 py-2 rounded-lg transition <?= $currentFilter === 'CANCELLED' ? 'bg-white text-slate-900 shadow-sm' : 'hover:text-slate-900' ?>"
        >
          Cancelled
        </a>
      </div>
    </div>

    <!-- ACTIVITIES LIST CONTAINER -->
    <div id="activitiesList" class="space-y-6">
      <?php if (empty($bookings)): ?>
        <div class="bg-white border border-slate-300/80 rounded-2xl p-10 sm:p-12 text-center space-y-4 shadow-sm">
          <div class="w-14 h-14 rounded-full bg-slate-100 border border-slate-200 text-slate-400 text-2xl font-bold flex items-center justify-center mx-auto">
            ✕
          </div>
          <div class="space-y-1">
            <h3 class="text-base font-bold text-slate-900">No bookings matching this view</h3>
            <p class="text-xs text-slate-500 max-w-md mx-auto leading-relaxed">
              You haven't made any bookings yet, or no bookings match the selected filter.
            </p>
          </div>
          <div class="pt-2 flex justify-center gap-3">
            <a href="chauffeur.php" class="px-5 py-2.5 rounded-xl bg-enterprise-green hover:bg-enterprise-greenDark text-white font-extrabold text-xs uppercase tracking-wider transition shadow-sm">
              Book Executive Chauffeur
            </a>
            <a href="hero-ev.php" class="px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white font-extrabold text-xs uppercase tracking-wider transition shadow-sm">
              Rent Self-Drive EV
            </a>
          </div>
        </div>
      <?php else: ?>
        <?php foreach ($bookings as $item): ?>
          <?php 
            $status = strtoupper($item['status'] ?? 'CONFIRMED');
            $isCancelled = ($status === 'CANCELLED');
            $badgeBg = $isCancelled ? 'bg-rose-100 text-rose-800 border-rose-200' : 'bg-emerald-100 text-emerald-800 border-emerald-200';
            $statusLabel = $item['statusLabel'] ?? ($isCancelled ? 'Booking Cancelled (Refunded)' : 'Confirmed & Allocated');
          ?>
          <div class="bg-white border border-slate-300/90 rounded-2xl p-5 sm:p-7 shadow-sm space-y-5 transition-all hover:border-slate-400">
            <!-- Card Header -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200">
              <div class="flex flex-wrap items-center gap-2.5">
                <span class="font-mono text-sm font-black text-slate-900 bg-slate-100 border border-slate-300 px-3 py-1 rounded-lg">
                  <?= htmlspecialchars($item['ref'] ?? '') ?>
                </span>
                <span class="font-extrabold text-xs text-slate-900 tracking-tight">
                  <?= htmlspecialchars($item['serviceTitle'] ?? 'Executive Service') ?>
                </span>
                <span class="text-[11px] font-mono font-bold px-2.5 py-0.5 rounded-full border <?= $badgeBg ?>">
                  <?= htmlspecialchars($statusLabel) ?>
                </span>
              </div>
              <div class="text-xs text-slate-400 font-mono">
                Booked: <?= htmlspecialchars($item['createdAt'] ?? 'Recent') ?>
              </div>
            </div>

            <!-- Route & Schedule Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
              <div class="md:col-span-2 space-y-3">
                <div class="space-y-2 text-xs">
                  <div>
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 block">Pick-up Location</span>
                    <span class="font-bold text-slate-900 text-sm block mt-0.5"><?= htmlspecialchars($item['pickup'] ?? '') ?></span>
                  </div>
                  <div>
                    <span class="text-[10px] font-black uppercase tracking-wider text-slate-500 block">Drop-off Destination</span>
                    <span class="font-bold text-slate-900 text-sm block mt-0.5"><?= htmlspecialchars($item['dropoff'] ?? '') ?></span>
                  </div>
                </div>

                <div class="flex flex-wrap gap-4 pt-2 text-xs text-slate-600 border-t border-slate-100">
                  <div>
                    <span class="text-[10px] font-mono font-bold uppercase text-slate-400 block">Schedule</span>
                    <span class="font-semibold text-slate-800"><?= htmlspecialchars($item['schedule'] ?? 'Upcoming') ?></span>
                  </div>
                  <div>
                    <span class="text-[10px] font-mono font-bold uppercase text-slate-400 block">Vehicle</span>
                    <span class="font-semibold text-slate-800"><?= htmlspecialchars($item['vehicleType'] ?? 'Executive Saloon') ?></span>
                  </div>
                </div>
              </div>

              <!-- Driver & Total Paid Card -->
              <div class="bg-slate-50 border border-slate-200/80 rounded-xl p-4 space-y-3 flex flex-col justify-between">
                <div>
                  <div class="flex items-center justify-between pb-2 border-b border-slate-200/60">
                    <span class="text-[10px] font-mono font-bold uppercase tracking-wider text-slate-500">Service Status</span>
                    <span class="text-[9px] font-mono font-bold text-emerald-800 bg-emerald-100 px-1.5 py-0.5 rounded">TfL Licensed</span>
                  </div>
                  <div class="mt-2 space-y-1 text-xs">
                    <div class="font-bold text-slate-900"><?= htmlspecialchars($item['driverName'] ?? 'Mr. David Miller') ?></div>
                    <div class="text-slate-600 text-[11px]"><?= htmlspecialchars($item['driverVehicle'] ?? 'Mercedes E-Class (LD26 ECV)') ?></div>
                    <div class="text-[11px] text-slate-500 font-mono">Operator ID: #008912/01</div>
                  </div>
                </div>

                <div class="pt-2 border-t border-slate-200/60 flex items-center justify-between">
                  <span class="text-xs text-slate-500 font-medium">Total Paid:</span>
                  <span class="text-base font-black font-mono text-emerald-900">£<?= number_format((float)($item['totalPayable'] ?? 0), 2) ?></span>
                </div>
              </div>
            </div>

            <!-- Card Actions -->
            <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-3 text-xs">
              <div class="flex items-center gap-2">
                <a 
                  href="tel:02079460990" 
                  class="px-3.5 py-2 border border-slate-300 hover:border-slate-400 text-slate-700 font-semibold rounded-lg transition"
                >
                  Contact Dispatch (020 7946 0990)
                </a>
              </div>

              <div>
                <?php if (!$isCancelled): ?>
                  <!-- US-13: Cancel Booking Action -->
                  <form action="activities.php" method="POST" class="inline">
                    <input type="hidden" name="action" value="cancel">
                    <input type="hidden" name="booking_ref" value="<?= htmlspecialchars($item['ref'] ?? '') ?>">
                    <button 
                      type="submit" 
                      class="px-4 py-2 text-rose-600 hover:text-rose-800 hover:bg-rose-50 font-bold rounded-lg transition cursor-pointer"
                    >
                      Cancel Booking
                    </button>
                  </form>
                <?php else: ?>
                  <a 
                    href="chauffeur.php" 
                    class="px-4 py-2 bg-enterprise-green hover:bg-enterprise-greenDark text-white font-extrabold rounded-lg uppercase tracking-wider transition shadow-sm"
                  >
                    Book Again →
                  </a>
                <?php endif; ?>
              </div>
            </div>

          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </main>

  <!-- FOOTER -->
  <footer class="bg-white border-t border-slate-200 py-6 mt-10">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500">
      <div>
        © 2026 PrivateHire Cars London Ltd. COMP1807 Agile Development with SCRUM.
      </div>
      <div class="flex items-center gap-4">
        <span>🔒 Verified by VISA Check</span>
        <span>💳 PayPal Accepted</span>
        <span>📞 24/7 Dispatch: 020 7946 0990</span>
      </div>
    </div>
  </footer>

</body>
</html>
