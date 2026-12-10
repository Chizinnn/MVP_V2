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
  <?php elseif (!empty($_GET['pending_payment'])): ?>
    <div class="bg-amber-900 border-b border-amber-700/80 text-white py-3 px-4 shadow-inner">
      <div class="max-w-[1280px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-3 text-xs sm:text-sm">
        <div class="flex items-center gap-3">
          <span class="px-2.5 py-1 rounded bg-amber-800 border border-amber-600 font-mono font-black text-[11px] uppercase tracking-wider text-amber-200">
            Payment Hold · 10m
          </span>
          <span class="font-semibold text-amber-50">
            A payment issue occurred. Your vehicle is locked for 10 minutes so you can complete payment without losing it.
          </span>
        </div>
        <?php if (!empty($_GET['ref'])): ?>
          <span class="font-mono bg-slate-950/80 px-2.5 py-1 rounded border border-amber-500/50 text-amber-300 font-bold">
            Ref: <?= htmlspecialchars($_GET['ref']) ?>
          </span>
        <?php endif; ?>
      </div>
    </div>
  <?php elseif (!empty($_GET['expired'])): ?>
    <div class="bg-rose-900 border-b border-rose-700/80 text-white py-3 px-4 shadow-inner">
      <div class="max-w-[1280px] mx-auto flex items-center gap-3 text-xs sm:text-sm">
        <span class="px-2.5 py-1 rounded bg-rose-800 border border-rose-600 font-mono font-black text-[11px] uppercase tracking-wider text-rose-200">
          Hold Expired
        </span>
        <span class="font-semibold text-slate-100">
          The 10-minute payment hold has expired and the vehicle has been released.
        </span>
      </div>
    </div>
  <?php elseif (!empty($_GET['cancelled'])): ?>
    <div class="bg-rose-900 border-b border-rose-700/80 text-white py-3 px-4 shadow-inner">
      <div class="max-w-[1280px] mx-auto flex items-center gap-3 text-xs sm:text-sm">
        <span class="px-2.5 py-1 rounded bg-rose-800 border border-rose-600 font-mono font-black text-[11px] uppercase tracking-wider text-rose-200">
          Booking Cancelled
        </span>
        <span class="font-semibold text-slate-100">
          Reservation has been cancelled successfully.
        </span>
      </div>
    </div>
  <?php elseif (!empty($_GET['cancel_error'])): ?>
    <div class="bg-amber-900 border-b border-amber-700/80 text-white py-3 px-4 shadow-inner">
      <div class="max-w-[1280px] mx-auto flex items-center gap-3 text-xs sm:text-sm">
        <span class="px-2.5 py-1 rounded bg-amber-800 border border-amber-600 font-mono font-black text-[11px] uppercase tracking-wider text-amber-200">
          Cannot Cancel
        </span>
        <span class="font-semibold text-slate-100">
          Online cancellation closes 24 hours before pick-up. Within 24h: contact Call Centre.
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
  <main class="flex-grow w-full min-h-screen flex flex-col lg:flex-row">

      <!-- LEFT COLUMN: Full-height Sidebar (My Profile | My Bookings) -->
      <?php
        $activeTab = 'bookings';
        include __DIR__ . '/partials/account-sidebar.html.php';
      ?>

      <!-- RIGHT COLUMN: My Bookings Details -->
      <div class="flex-1 w-full min-w-0 px-6 sm:px-10 lg:px-14 py-8 sm:py-12 space-y-6">

        <!-- Header Section (Compact) -->
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 pb-5 border-b border-slate-300/80">
          <div>
            <h2 class="text-2xl sm:text-3xl font-extrabold font-serif text-slate-900 tracking-tight">
              My Bookings
            </h2>
            <p class="text-xs text-slate-500 mt-1">
              Track your reservations, download receipts, or manage upcoming trips.
            </p>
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
          href="activities.php?filter=PENDING" 
          class="px-4 py-2 rounded-lg transition <?= $currentFilter === 'PENDING' ? 'bg-white text-amber-800 shadow-sm' : 'hover:text-slate-900' ?>"
        >
          Pending Payment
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
            $isPending = ($status === 'PENDING_PAYMENT');
            $isExpired = ($status === 'EXPIRED');
            $isCancelled = ($status === 'CANCELLED');
            $isInactive = ($isCancelled || $isExpired);
            $lockedUntilTs = (int)($item['lockedUntilTs'] ?? 0);

            if ($isPending) {
                $badgeBg = 'bg-amber-100 text-amber-900 border-amber-300';
            } elseif ($isInactive) {
                $badgeBg = 'bg-rose-100 text-rose-800 border-rose-200';
            } else {
                $badgeBg = 'bg-emerald-100 text-emerald-800 border-emerald-200';
            }

            $statusLabel = $item['statusLabel'] ?? ($isCancelled ? 'Booking Cancelled (Refunded)' : ($isExpired ? 'Payment Hold Expired' : ($isPending ? 'Payment Pending (10m Hold)' : 'Confirmed & Allocated')));
          ?>
          <div class="bg-white border <?= $isPending ? 'border-amber-300 ring-1 ring-amber-200' : 'border-slate-200' ?> rounded-2xl p-5 sm:p-6 shadow-sm space-y-5 transition-all hover:border-slate-300" data-booking-card="<?= htmlspecialchars($item['ref'] ?? '') ?>">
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
              <span class="js-card-badge text-xs font-mono font-bold px-3 py-1 rounded-full border <?= $badgeBg ?>">
                <?= htmlspecialchars($statusLabel) ?>
              </span>
            </div>

            <?php if ($isPending && $lockedUntilTs > 0): ?>
              <div class="rounded-xl border border-amber-300 bg-amber-50 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div class="text-xs sm:text-sm text-amber-950 font-medium">
                  Payment interrupted — this vehicle is temporarily locked for you. Complete payment before the timer expires.
                </div>
                <div class="flex items-center gap-2 shrink-0">
                  <span class="text-[11px] font-mono uppercase tracking-wider text-amber-800 font-bold">Time Left</span>
                  <span
                    class="js-hold-countdown font-mono text-base sm:text-lg font-black px-3 py-1 rounded-lg bg-amber-900 text-amber-100"
                    data-locked-until-ts="<?= $lockedUntilTs ?>"
                    data-server-now="<?= (int)($serverNowTs ?? time()) ?>"
                  >
                    10:00
                  </span>
                </div>
              </div>
            <?php endif; ?>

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
              <?php if ($isPending): ?>
                <form action="activities.php" method="POST" class="inline">
                  <input type="hidden" name="action" value="cancel">
                  <input type="hidden" name="booking_ref" value="<?= htmlspecialchars($item['ref'] ?? '') ?>">
                  <button 
                    type="submit" 
                    class="px-4 py-2 text-rose-600 hover:text-rose-800 hover:bg-rose-50 font-bold rounded-xl transition cursor-pointer"
                  >
                    Cancel Hold
                  </button>
                </form>
                <form action="activities.php" method="POST" class="inline">
                  <input type="hidden" name="action" value="retry_payment">
                  <input type="hidden" name="booking_ref" value="<?= htmlspecialchars($item['ref'] ?? '') ?>">
                  <button 
                    type="submit" 
                    class="js-retry-pay-btn px-5 py-2.5 bg-enterprise-green hover:bg-enterprise-greenDark text-white font-extrabold text-xs uppercase tracking-wider rounded-xl transition shadow-sm cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                  >
                    Complete Payment (£<?= number_format((float)($item['totalPayable'] ?? 0), 2) ?>) →
                  </button>
                </form>
              <?php elseif (!$isInactive): ?>
                <a
                  href="booking-confirmed.php?ref=<?= urlencode($item['ref'] ?? '') ?>"
                  class="px-4 py-2 border border-emerald-600 text-emerald-700 hover:bg-emerald-50 font-bold rounded-xl transition"
                >
                  View &amp; Print Receipt
                </a>
                <?php
                  // [US-21 AC1/AC2] Allow online self-cancellation only at least 24 hours before pick-up.
                  $cancelCheck = canSelfCancelBooking($item, (int)($serverNowTs ?? time()));
                  $cancelTooltip = $cancelCheck['reason'] === 'pickup_passed' ? 'Pick-up time has passed' : 'Within 24h: contact Call Centre';
                ?>
                <?php if ($cancelCheck['allowed']): ?>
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
                <span class="inline-block" title="<?= htmlspecialchars($cancelTooltip) ?>">
                  <button
                    type="button"
                    disabled
                    aria-disabled="true"
                    title="<?= htmlspecialchars($cancelTooltip) ?>"
                    class="px-4 py-2 text-slate-400 font-bold rounded-xl cursor-not-allowed opacity-60"
                  >
                    Cancel Booking
                  </button>
                </span>
                <?php endif; ?>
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

      </div>
  </main>

  <script src="assets/JS/hero-ev.js"></script>
  <script>
    // [US-11a AC5] 10-minute vehicle hold countdown timers on My Bookings.
    const danhSachDongHo = document.querySelectorAll('.js-hold-countdown');

    if (danhSachDongHo.length > 0) {
      const lucMoTrang = Date.now();

      function doiSangPhutGiay(tongGiay) {
        if (tongGiay < 0) tongGiay = 0;
        const phut = Math.floor(tongGiay / 60);
        const giay = tongGiay % 60;
        const chuoiPhut = phut < 10 ? '0' + phut : '' + phut;
        const chuoiGiay = giay < 10 ? '0' + giay : '' + giay;
        return chuoiPhut + ':' + chuoiGiay;
      }

      function capNhatDongHo() {
        const soGiayDaTroiQua = Math.floor((Date.now() - lucMoTrang) / 1000);

        for (let i = 0; i < danhSachDongHo.length; i++) {
          const dongHo = danhSachDongHo[i];
          const mocHetHan = parseInt(dongHo.dataset.lockedUntilTs, 10);
          const gioServerLucDau = parseInt(dongHo.dataset.serverNow, 10);
          const giayConLai = mocHetHan - (gioServerLucDau + soGiayDaTroiQua);

          if (giayConLai <= 0) {
            dongHo.textContent = '00:00 · Expired';
            dongHo.classList.remove('bg-amber-900', 'text-amber-100');
            dongHo.classList.add('bg-rose-900', 'text-rose-100');

            // Disable retry payment button once the 10-minute hold expires.
            const card = dongHo.closest('[data-booking-card]');
            if (card) {
              const nutThanhToan = card.querySelector('.js-retry-pay-btn');
              if (nutThanhToan) {
                // [US-17a AC6] Disable Retry Payment button to prevent double submission.
      nutThanhToan.disabled = true;
                nutThanhToan.textContent = 'Hold Expired';
              }
              const nhanTrangThai = card.querySelector('.js-card-badge');
              if (nhanTrangThai) {
                nhanTrangThai.textContent = 'Payment Hold Expired';
                nhanTrangThai.className = 'js-card-badge text-xs font-mono font-bold px-3 py-1 rounded-full border bg-rose-100 text-rose-800 border-rose-200';
              }
            }
          } else {
            dongHo.textContent = doiSangPhutGiay(giayConLai);
          }
        }
      }

      capNhatDongHo();
      setInterval(capNhatDongHo, 1000);
    }
  </script>
</body>
</html>
