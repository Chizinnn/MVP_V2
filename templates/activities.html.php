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
  <?php elseif (!empty($_GET['deleted'])): ?>
    <div class="bg-slate-800 border-b border-slate-700 text-white py-3 px-4 shadow-inner">
      <div class="max-w-[1280px] mx-auto flex items-center gap-3 text-xs sm:text-sm">
        <span class="px-2.5 py-1 rounded bg-slate-700 border border-slate-600 font-mono font-black text-[11px] uppercase tracking-wider text-slate-200">
          Deleted
        </span>
        <span class="font-semibold text-slate-100">
          Booking has been removed from your history.
        </span>
      </div>
    </div>
  <?php endif; ?>

  <!-- MAIN ACTIVITIES CONTENT AREA -->
  <main class="flex-grow max-w-[1280px] w-full mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-8">
    
    <!-- Header Section (Compact) -->
    <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-5 border-b border-slate-300/80">
      <div>
        <a href="hero-ev.php" class="inline-flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-slate-500 hover:text-emerald-800 mb-2">
          <span>←</span>
          <span>Back to Home</span>
        </a>
        <h1 class="text-3xl sm:text-4xl font-extrabold font-serif text-slate-900 tracking-tight">
          My Bookings
        </h1>
      </div>

      <!-- Quick Stats -->
      <div class="flex items-center gap-3 shrink-0">
        <div class="bg-white border border-slate-200 rounded-xl px-5 py-2.5 shadow-xs text-center">
          <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Active</span>
          <span class="font-serif font-black text-2xl text-emerald-800"><?= $activeCount ?></span>
        </div>
        <div class="bg-white border border-slate-200 rounded-xl px-5 py-2.5 shadow-xs text-center">
          <span class="block text-[11px] font-bold uppercase tracking-wider text-slate-400">Total</span>
          <span class="font-serif font-black text-2xl text-slate-800"><?= $totalCount ?></span>
        </div>
      </div>
    </div>

    <!-- BOOKING SEARCH BAR (LARGE & CLEAR) -->
    <form action="activities.php" method="GET" class="bg-white border border-slate-200 rounded-2xl p-4 sm:p-5 shadow-sm flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
      <div class="flex-1 relative">
        <input 
          type="text" 
          name="ref" 
          value="<?= htmlspecialchars($_GET['ref'] ?? '') ?>"
          required 
          placeholder="Search by Booking Reference (e.g. PHC-88912 or LDN-27278)..." 
          class="w-full h-13 sm:h-14 bg-slate-50 border border-slate-300 rounded-xl px-4 text-sm sm:text-base font-mono font-bold uppercase text-slate-900 placeholder:normal-case placeholder:font-sans placeholder:font-medium placeholder:text-slate-400 focus:outline-none focus:border-emerald-600 focus:bg-white transition"
        >
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <?php if (!empty($_GET['ref'])): ?>
          <a href="activities.php" class="h-13 sm:h-14 px-4 rounded-xl border border-slate-300 text-slate-700 font-bold text-sm inline-flex items-center justify-center hover:bg-slate-50 transition">
            Reset
          </a>
        <?php endif; ?>
        <button 
          type="submit" 
          class="w-full sm:w-auto h-13 sm:h-14 px-7 rounded-xl bg-enterprise-green hover:bg-enterprise-greenDark text-white font-extrabold text-sm uppercase tracking-wider transition shadow-sm flex items-center justify-center gap-2 cursor-pointer whitespace-nowrap"
        >
          <span>Search Booking</span>
          <span>→</span>
        </button>
      </div>
    </form>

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
            <a href="hero-ev.php?service=chauffeur" class="px-5 py-2.5 rounded-xl bg-enterprise-green hover:bg-enterprise-greenDark text-white font-extrabold text-xs uppercase tracking-wider transition shadow-sm">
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
          <div class="bg-white border border-slate-200 rounded-2xl p-5 sm:p-6 shadow-sm space-y-5 transition-all hover:border-slate-300">
            <!-- Card Header -->
            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
              <div class="flex flex-wrap items-center gap-3">
                <span class="font-mono text-sm sm:text-base font-black text-slate-900 bg-slate-100 border border-slate-200 px-3 py-1 rounded-lg">
                  <?= htmlspecialchars($item['ref'] ?? '') ?>
                </span>
                <h3 class="font-extrabold text-base sm:text-lg text-slate-900">
                  <?= htmlspecialchars($item['serviceTitle'] ?? 'Executive Service') ?>
                </h3>
              </div>
              <span class="text-xs font-mono font-bold px-3 py-1 rounded-full border <?= $badgeBg ?>">
                <?= htmlspecialchars($statusLabel) ?>
              </span>
            </div>

            <!-- Route, Schedule & Total -->
            <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-center">
              <div class="md:col-span-8 grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
                <div>
                  <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block">Pick-up</span>
                  <strong class="font-bold text-slate-900 text-sm sm:text-base block mt-0.5"><?= htmlspecialchars($item['pickup'] ?? '') ?></strong>
                </div>
                <div>
                  <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block">Drop-off / Return</span>
                  <strong class="font-bold text-slate-900 text-sm sm:text-base block mt-0.5"><?= htmlspecialchars($item['dropoff'] ?? '') ?></strong>
                </div>
                <div>
                  <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block">Schedule</span>
                  <span class="font-mono font-semibold text-slate-800 block mt-0.5"><?= htmlspecialchars($item['schedule'] ?? 'Upcoming') ?></span>
                </div>
                <div>
                  <span class="text-xs font-bold uppercase tracking-wider text-slate-400 block">Vehicle</span>
                  <span class="font-semibold text-slate-800 block mt-0.5"><?= htmlspecialchars($item['vehicleType'] ?? 'Executive Saloon') ?></span>
                </div>
              </div>

              <!-- Total Paid Box -->
              <div class="md:col-span-4 bg-[#F4F1EA] border border-black/10 rounded-xl p-4 flex items-center justify-between md:flex-col md:items-end md:justify-center gap-1">
                <span class="text-xs font-bold uppercase tracking-wider text-slate-500">Total Paid</span>
                <strong class="text-2xl font-black font-mono text-emerald-800">£<?= number_format((float)($item['totalPayable'] ?? 0), 2) ?></strong>
              </div>
            </div>

            <!-- Card Actions -->
            <div class="pt-4 border-t border-slate-100 flex flex-wrap items-center justify-end gap-3 text-xs sm:text-sm">
              <?php if (!$isCancelled): ?>
                <form action="activities.php" method="POST" class="inline">
                  <input type="hidden" name="action" value="cancel">
                  <input type="hidden" name="booking_ref" value="<?= htmlspecialchars($item['ref'] ?? '') ?>">
                  <button 
                    type="submit" 
                    class="px-4 py-2 text-rose-600 hover:text-rose-800 hover:bg-rose-50 font-bold rounded-xl transition cursor-pointer"
                  >
                    Cancel Booking
                  </button>
                </form>
              <?php else: ?>
                <form action="activities.php" method="POST" class="inline" onsubmit="return confirm('Delete this booking from your history?');">
                  <input type="hidden" name="action" value="delete">
                  <input type="hidden" name="booking_ref" value="<?= htmlspecialchars($item['ref'] ?? '') ?>">
                  <button 
                    type="submit" 
                    class="px-4 py-2 border border-slate-300 text-slate-600 hover:text-rose-700 hover:border-rose-300 hover:bg-rose-50 font-bold rounded-xl transition cursor-pointer"
                  >
                    Delete
                  </button>
                </form>
                <a 
                  href="hero-ev.php" 
                  class="px-5 py-2.5 bg-enterprise-green hover:bg-enterprise-greenDark text-white font-extrabold text-xs uppercase tracking-wider rounded-xl transition shadow-sm"
                >
                  Book Again →
                </a>
              <?php endif; ?>
            </div>

          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>

  </main>

  <script src="assets/JS/hero-ev.js"></script>
</body>
</html>
