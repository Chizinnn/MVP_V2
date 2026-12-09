<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Booking Confirmed · <?= htmlspecialchars($booking['ref']) ?> — ECAR Executive</title>

  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            enterprise: {
              dark: '#0A0D10',
              green: '#059669',
              greenDark: '#047857',
            }
          },
          fontFamily: {
            sans: ['Inter', 'Manrope', 'sans-serif'],
            serif: ['Playfair Display', 'Georgia', 'serif'],
            mono: ['JetBrains Mono', 'monospace'],
          }
        }
      }
    }
  </script>

  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&family=JetBrains+Mono:wght@400;500;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/CSS/style.css" />
  <style>
    @media print {
      @page { size: A4; margin: 14mm; }
      body { background: #FFFFFF !important; }
      .no-print { display: none !important; }
      .print-card { border: 1px solid #cbd5e1 !important; box-shadow: none !important; }
    }
  </style>
</head>
<body class="min-h-screen antialiased bg-[#F8F6F0] text-[#101513] py-8 px-4 sm:px-6">
  <div class="max-w-[920px] mx-auto space-y-6">

    <!-- Top Header & 3 Completed Steps -->
    <header class="no-print flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-4 border-b border-black/10">
      <a href="hero-ev.php" class="text-sm font-mono font-extrabold tracking-widest uppercase text-[#101513]">
        ECAR EXECUTIVE
      </a>
      <div class="flex flex-wrap items-center gap-2 text-xs font-mono">
        <span class="px-3 py-1.5 rounded-lg bg-emerald-100 text-emerald-900 border border-emerald-200 font-bold">
          1. Select Vehicle ✓
        </span>
        <span class="px-3 py-1.5 rounded-lg bg-emerald-100 text-emerald-900 border border-emerald-200 font-bold">
          2. Trip Details ✓
        </span>
        <span class="px-3 py-1.5 rounded-lg bg-emerald-700 text-white font-bold">
          3. Payment ✓
        </span>
      </div>
    </header>

    <!-- Main Confirmation & Online Receipt Card (US-19) -->
    <section class="print-card bg-white border border-black/10 rounded-2xl p-6 sm:p-10 shadow-sm space-y-8">

      <!-- Success Header -->
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-black/10">
        <div class="flex items-start gap-4">
          <div class="w-12 h-12 rounded-full bg-emerald-100 border border-emerald-300 text-emerald-700 flex items-center justify-center text-xl font-black shrink-0">
            ✓
          </div>
          <div>
            <h1 class="font-serif text-2xl sm:text-3xl font-bold text-[#101513]">
              Booking Confirmed
            </h1>
            <p class="text-sm text-slate-600 mt-1">
              Your executive electric vehicle is reserved and allocated.
              <?php if (!empty($emailStatus['sent'])): ?>
                Confirmation email sent to <strong class="text-slate-900"><?= htmlspecialchars($recipientEmail ?? '') ?></strong>.
              <?php else: ?>
                Your booking is confirmed. Email delivery to <strong class="text-slate-900"><?= htmlspecialchars($recipientEmail ?? '') ?></strong> is delayed or could not be sent.
              <?php endif; ?>
            </p>
            <?php if (!empty($resendEmailNotice)): ?>
              <p class="mt-2 inline-block px-3 py-1 rounded-lg <?= !empty($resendEmailFailed) ? 'bg-amber-50 border border-amber-200 text-amber-900' : 'bg-emerald-50 border border-emerald-200 text-emerald-800' ?> text-xs font-semibold">
                <?= !empty($resendEmailFailed) ? '⚠' : '✓' ?> <?= htmlspecialchars($resendEmailNotice) ?>
              </p>
            <?php endif; ?>
            <!-- [US-18a AC5] Warning banner if confirmation email delivery fails within 60 seconds -->
          <p id="emailFallback60sNotice" class="<?= empty($emailStatus['sent']) ? '' : 'hidden' ?> mt-2 px-3 py-1.5 rounded-lg bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-900">
              If you did not receive the email, please click resend or contact us.
            </p>
            <form action="booking-confirmed.php?ref=<?= urlencode($booking['ref']) ?>" method="POST" class="no-print mt-2.5 flex flex-wrap items-center gap-2">
              <input type="hidden" name="action" value="resend_email">
              <span class="text-xs text-slate-500">Didn't receive the email?</span>
              <button type="submit" class="px-3 py-1 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 text-xs font-bold text-slate-800 transition cursor-pointer">
                Resend Confirmation Email
              </button>
            </form>
          </div>
        </div>
        <div class="shrink-0 flex flex-col sm:items-end gap-1.5">
          <span class="inline-block font-mono text-sm font-bold px-4 py-2 rounded-xl bg-emerald-50 text-emerald-900 border border-emerald-200">
            REF: <?= htmlspecialchars($booking['ref']) ?>
          </span>
          <span class="inline-block font-mono text-xs font-semibold px-3 py-1 rounded-lg bg-slate-100 text-slate-700 border border-slate-200">
            Receipt ID: <?= htmlspecialchars($booking['receiptId'] ?? '') ?>
          </span>
        </div>
      </div>

      <!-- Two-Column Journey Details & Online Receipt (US-19) -->
      <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">

        <!-- Left: Journey & Vehicle Details -->
        <div class="md:col-span-7 space-y-4">
          <h2 class="text-xs font-mono font-bold uppercase tracking-wider text-slate-500">
            Journey &amp; Vehicle Details
          </h2>

          <div class="space-y-3 text-sm">
            <div class="pb-3 border-b border-slate-100">
              <span class="block text-xs font-mono uppercase tracking-wider text-slate-400">Service &amp; Vehicle</span>
              <strong class="block text-base font-bold text-slate-900 mt-0.5"><?= htmlspecialchars($booking['serviceTitle']) ?></strong>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pb-3 border-b border-slate-100">
              <div>
                <span class="block text-xs font-mono uppercase tracking-wider text-slate-400">Pick-up</span>
                <strong class="block font-semibold text-slate-900 mt-0.5"><?= htmlspecialchars($booking['pickup']) ?></strong>
              </div>
              <div>
                <span class="block text-xs font-mono uppercase tracking-wider text-slate-400">Drop-off / Return</span>
                <strong class="block font-semibold text-slate-900 mt-0.5"><?= htmlspecialchars($booking['dropoff']) ?></strong>
              </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pb-3 border-b border-slate-100">
              <div>
                <span class="block text-xs font-mono uppercase tracking-wider text-slate-400">Schedule</span>
                <strong class="block font-mono text-slate-900 mt-0.5"><?= htmlspecialchars($booking['schedule']) ?></strong>
              </div>
              <div>
                <span class="block text-xs font-mono uppercase tracking-wider text-slate-400">Duration</span>
                <strong class="block font-semibold text-slate-900 mt-0.5"><?= htmlspecialchars($booking['durationLabel'] ?: 'Standard Rental') ?></strong>
              </div>
            </div>
            <div class="<?= !empty($booking['passengers']) ? 'pb-3 border-b border-slate-100' : '' ?>">
              <span class="block text-xs font-mono uppercase tracking-wider text-slate-400">Driver / Allocation</span>
              <strong class="block font-semibold text-slate-900 mt-0.5"><?= htmlspecialchars($booking['driverName']) ?></strong>
            </div>
            <?php if (!empty($booking['passengers'])): ?>
              <div>
                <span class="block text-xs font-mono uppercase tracking-wider text-slate-400">Passengers</span>
                <strong class="block font-semibold text-slate-900 mt-0.5"><?= (int)$booking['passengers'] ?></strong>
              </div>
            <?php endif; ?>
          </div>
        </div>

        <!-- Right: Online Receipt Box (#F4F1EA) -->
        <div class="md:col-span-5 bg-[#F4F1EA] border border-black/10 rounded-xl p-5 space-y-4">
          <div class="flex items-center justify-between border-b border-black/10 pb-3">
            <div>
              <h2 class="text-xs font-mono font-bold uppercase tracking-wider text-slate-700">
                Online Receipt
              </h2>
              <span class="block text-[11px] font-mono text-slate-500 mt-0.5">
                Receipt ID: <strong class="text-slate-800"><?= htmlspecialchars($booking['receiptId'] ?? '') ?></strong>
              </span>
            </div>
            <span class="text-[11px] font-mono font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 border border-emerald-200">
              Paid &amp; Confirmed
            </span>
          </div>

          <!-- Customer Details (US-19 AC3) -->
          <div class="pb-3 border-b border-black/10 space-y-1.5 text-xs">
            <span class="block font-mono font-bold uppercase tracking-wider text-slate-500">Customer Details</span>
            <div class="flex items-center justify-between gap-2 text-slate-700">
              <span>Name</span>
              <strong class="text-slate-900 text-right"><?= htmlspecialchars($customerDetails['name'] ?? '') ?></strong>
            </div>
            <div class="flex items-center justify-between gap-2 text-slate-700">
              <span>Email</span>
              <span class="font-mono text-slate-900 text-right break-all"><?= htmlspecialchars($customerDetails['email'] ?? '') ?></span>
            </div>
            <div class="flex items-center justify-between gap-2 text-slate-700">
              <span>Phone</span>
              <span class="font-mono text-slate-900 text-right"><?= htmlspecialchars(($customerDetails['phone'] ?? '') !== '' ? $customerDetails['phone'] : 'Not provided') ?></span>
            </div>
          </div>

          <div class="space-y-2.5 text-sm">
            <div class="flex items-center justify-between text-slate-600">
              <span>Booking REF</span>
              <strong class="font-mono text-slate-900"><?= htmlspecialchars($booking['ref']) ?></strong>
            </div>
            <div class="flex items-center justify-between text-slate-600">
              <span>Payment Method</span>
              <strong class="font-mono text-slate-900"><?= htmlspecialchars($booking['paymentMethod'] ?: 'VISA •••• 4242') ?></strong>
            </div>
            <div class="flex items-center justify-between text-slate-600">
              <span>Issued At</span>
              <span class="font-mono text-slate-800"><?= htmlspecialchars($booking['createdAt']) ?></span>
            </div>
            <div class="pt-2 border-t border-black/10 space-y-2">
              <div class="flex items-center justify-between text-slate-700">
                <span>Vehicle Base Rate</span>
                <span class="font-mono">£<?= number_format($baseFare, 2) ?></span>
              </div>
              <?php if (!empty($addons)): ?>
                <?php foreach ($addons as $addonItem): ?>
                  <?php
                    $qty = max(1, (int)($addonItem['qty'] ?? 1));
                    $unitPrice = (float)($addonItem['unit_price'] ?? 0);
                    $lineTotal = (float)($addonItem['total_price'] ?? 0);
                  ?>
                  <div class="flex items-start justify-between gap-2 text-slate-700">
                    <div>
                      <span>
                        <?= htmlspecialchars($addonItem['label'] ?? 'Add-on') ?>
                        <span class="font-mono text-xs text-slate-500">× <?= $qty ?></span>
                      </span>
                      <?php if ($qty > 1 && $unitPrice > 0): ?>
                        <span class="block text-[11px] font-mono text-slate-500">£<?= number_format($unitPrice, 2) ?> each</span>
                      <?php endif; ?>
                      <?php if (!empty($addonItem['meta'])): ?>
                        <span class="block text-[11px] text-slate-500"><?= htmlspecialchars($addonItem['meta']) ?></span>
                      <?php endif; ?>
                    </div>
                    <span class="font-mono shrink-0">£<?= number_format($lineTotal, 2) ?></span>
                  </div>
                <?php endforeach; ?>
              <?php else: ?>
                <div class="flex items-center justify-between text-slate-500 text-xs">
                  <span>Selected Add-ons (None)</span>
                  <span class="font-mono">£0.00</span>
                </div>
              <?php endif; ?>
            </div>
            <div class="pt-2 border-t border-black/10 flex items-center justify-between text-slate-700">
              <span>Subtotal</span>
              <span class="font-mono">£<?= number_format($subtotal, 2) ?></span>
            </div>
            <?php if ($discount > 0): ?>
              <div class="flex items-center justify-between text-emerald-700 font-medium">
                <span>15% Online Discount</span>
                <span class="font-mono">-£<?= number_format($discount, 2) ?></span>
              </div>
            <?php else: ?>
              <div class="flex items-center justify-between text-amber-800 font-medium">
                <span><?= !empty($receiptBreakdown['isOnline']) ? 'Discount' : 'Discount (Standard Gross Tariff · Call Centre)' ?></span>
                <span class="font-mono">£0.00</span>
              </div>
            <?php endif; ?>
            <div class="flex items-center justify-between text-slate-700 pb-3 border-b border-black/10">
              <span>VAT (20%)</span>
              <span class="font-mono">£<?= number_format($vat, 2) ?></span>
            </div>
            <div class="flex items-baseline justify-between pt-1">
              <div>
                <span class="font-bold text-slate-900">Total Paid</span>
                <span class="text-[11px] font-mono text-slate-500 ml-1">INCL. VAT</span>
              </div>
              <strong class="text-2xl font-mono font-extrabold text-emerald-800">
                £<?= number_format($totalPaid, 2) ?>
              </strong>
            </div>
          </div>
        </div>
      </div>

      <!-- 24-Hour Amendment & Cancellation Policy (US-18a AC4) -->
      <div class="rounded-xl bg-slate-50 border border-slate-200 px-4 py-3 text-xs sm:text-sm text-slate-700">
        <strong class="text-slate-900">24-Hour Amendment &amp; Cancellation Rule:</strong>
        Online amendment or cancellation is available up to 24 hours before your scheduled pick-up time. Within 24 hours of pick-up, please contact our Call Centre for assistance.
      </div>

      <!-- Actions: View, Download & Print Online Receipt (US-19) + View My Bookings -->
      <div class="no-print pt-6 border-t border-black/10 flex flex-wrap items-center justify-between gap-3">

          <a
            href="booking-confirmed.php?ref=<?= urlencode($booking['ref']) ?>&amp;download=1"
            class="h-11 px-5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-900 font-bold text-sm inline-flex items-center justify-center gap-2 transition"
          >
            <span>Download Receipt</span>
          </a>
          <!-- [US-19 AC4] Print A4 receipt -->
          <button
            type="button"
            onclick="window.print()"
            class="h-11 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-sm inline-flex items-center justify-center gap-2 transition cursor-pointer"
          >
            <span>Print Receipt</span>
          </button>

          <a
          href="activities.php"
          class="ml-auto h-11 px-5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-bold text-sm inline-flex items-center justify-center gap-2 transition">
          <span>View My Bookings</span>
          <span>→</span>
          </a>

      </div>

    </section>
  </div>
  <script>
    (function () {
      const fallbackEl = document.getElementById('emailFallback60sNotice');
      if (fallbackEl && fallbackEl.classList.contains('hidden')) {
        setTimeout(function () {
          fallbackEl.classList.remove('hidden');
        }, 60000);
      }
    })();
  </script>
</body>
</html>
