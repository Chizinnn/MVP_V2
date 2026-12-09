<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Call Centre Desk — ECAR Staff Portal</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/ecar-favicon.svg">
  <script src="https://cdn.tailwindcss.com"></script>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Manrope:wght@400;500;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/CSS/style.css?v=2">
</head>
<body class="bg-[#F4F1EA] text-[#101513] min-h-screen flex flex-col justify-between font-['Manrope',sans-serif]">

  <!-- Staff Top Bar -->
  <header class="bg-[#101513] text-white border-b border-white/10">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
      <div class="flex items-center gap-3">
        <a href="hero-ev.php" class="inline-flex items-center gap-2.5">
          <span class="brand-mark border-white/80"><span class="font-bold">E</span></span>
          <span class="text-xs sm:text-sm font-black tracking-[0.28em] text-white">ECAR</span>
        </a>
        <span class="px-2.5 py-0.5 rounded-full bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 font-mono text-[10px] font-bold uppercase tracking-wider">
          Call Centre Desk
        </span>
      </div>

      <div class="flex items-center gap-3 text-xs">
        <span class="hidden sm:inline text-slate-300">
          Staff: <strong class="text-white"><?= htmlspecialchars($staff['full_name'] ?? 'Staff') ?></strong>
        </span>
        <?php if (!empty($hasBackOffice)): ?>
          <a
            href="admin.php"
            class="px-3.5 py-1.5 rounded-full bg-emerald-500/20 hover:bg-emerald-500/30 border border-emerald-400/40 text-emerald-100 font-bold transition"
          >
            Back Office
          </a>
        <?php endif; ?>
        <a
          href="hero-ev.php"
          class="px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/20 border border-white/20 text-white font-bold transition"
        >
          Booking Portal →
        </a>
        <a
          href="login.php?action=logout&amp;redirect=hero-ev.php"
          class="px-3.5 py-1.5 rounded-full bg-rose-500/15 hover:bg-rose-500/25 border border-rose-400/30 text-rose-200 font-bold transition"
        >
          Sign Out
        </a>
      </div>
    </div>
  </header>

  <!-- Main Workspace -->
  <main class="max-w-6xl w-full mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-10 space-y-6 flex-1">
    <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
      <div>
        <p class="font-mono text-[11px] uppercase tracking-[0.2em] text-emerald-700 font-bold">Phone Booking Workflow</p>
        <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-slate-900 mt-1">
          Call Centre Staff Desk
        </h1>
      </div>
      <?php if (!empty($actingCustomer) || !empty($pendingLookup)): ?>
        <a
          href="call-centre.php?action=clear_customer"
          class="self-start md:self-auto px-4 py-2 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50 transition"
        >
          New Caller Search
        </a>
      <?php endif; ?>
    </div>

    <!-- Alerts -->
    <?php if ($error !== ''): ?>
      <div class="rounded-2xl border border-rose-300 bg-rose-50 px-5 py-3.5 text-sm font-semibold text-rose-900">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <?php if ($success !== ''): ?>
      <div class="rounded-2xl border border-emerald-300 bg-emerald-50 px-5 py-3.5 text-sm font-semibold text-emerald-900">
        <?= htmlspecialchars($success) ?>
      </div>
    <?php endif; ?>

    <!-- Simulated Email/SMS Dispatch Notice (US-24b) -->
    <?php if (!empty($dispatchNotice) && ($dispatchNotice['delivery'] ?? 'demo') === 'sent'): ?>
      <div class="rounded-2xl border border-emerald-300 bg-emerald-50 p-5 space-y-2 shadow-xs">
        <div class="flex flex-wrap items-center gap-2">
          <span class="px-2.5 py-0.5 rounded bg-emerald-700 text-white font-mono text-[10px] font-bold uppercase tracking-wider">
            Login Email Sent
          </span>
          <span class="text-xs font-bold text-emerald-950">
            To: <?= htmlspecialchars($dispatchNotice['email'] ?? '') ?>
          </span>
        </div>
        <p class="text-xs sm:text-sm text-emerald-950">
          The customer's account is <strong>Active</strong>. Their login email and default password have been sent by email.
          They must change the default password at first sign-in.
        </p>
      </div>
    <?php elseif (!empty($dispatchNotice)): ?>
      <div class="rounded-2xl border border-amber-300 bg-amber-50 p-5 space-y-2 shadow-xs">
        <div class="flex flex-wrap items-center gap-2">
          <span class="px-2.5 py-0.5 rounded bg-amber-700 text-white font-mono text-[10px] font-bold uppercase tracking-wider">
            <?= ($dispatchNotice['delivery'] ?? 'demo') === 'failed' ? 'Email Not Sent · Read Password To Caller' : 'Simulated Email / SMS Sent' ?>
          </span>
          <span class="text-xs font-bold text-amber-950">
            To: <?= htmlspecialchars($dispatchNotice['email'] ?? '') ?> · <?= htmlspecialchars($dispatchNotice['phone'] ?? '') ?>
          </span>
        </div>
        <p class="text-xs sm:text-sm text-amber-950">
          Your ECAR account is now <strong>Active</strong>. Default temporary password:
          <code class="px-2 py-0.5 rounded bg-white border border-amber-300 font-mono font-bold text-slate-900 select-all"><?= htmlspecialchars($dispatchNotice['default_password'] ?? '') ?></code>
        </p>
      </div>
    <?php endif; ?>

    <!-- STEP 1: Search Caller (US-12a) -->
    <section class="rounded-2xl bg-white border border-black/10 p-6 shadow-xs">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
        <div>
          <span class="font-mono text-[10px] uppercase tracking-widest text-emerald-700 font-bold">Step 1</span>
          <h2 class="text-lg font-extrabold text-slate-900">Search Caller by Email or Phone</h2>
        </div>
      </div>

      <form method="POST" action="call-centre.php" class="flex flex-col sm:flex-row gap-3">
        <input type="hidden" name="action" value="search_caller">
        <input
          type="text"
          name="search_keyword"
          value="<?= htmlspecialchars($searchKeyword) ?>"
          placeholder="Enter caller email (e.g. demo@ecar.co.uk) or phone number..."
          class="flex-1 h-11 px-4 rounded-xl border border-slate-300 bg-slate-50 text-sm text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white"
          required
        >
        <button
          type="submit"
          class="h-11 px-6 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs sm:text-sm font-bold tracking-wide transition cursor-pointer shrink-0"
        >
          Search Caller →
        </button>
      </form>
    </section>

    <!-- STEP 2A: Account Found -> Verify Identity (US-24a) -->
    <?php if (!empty($pendingLookup) && empty($actingCustomer)): ?>
      <section class="rounded-2xl bg-white border border-amber-300 p-6 shadow-xs space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
          <div>
            <span class="font-mono text-[10px] uppercase tracking-widest text-amber-700 font-bold">Step 2 · Identity Verification</span>
            <h2 class="text-lg font-extrabold text-slate-900">Verify Caller Before Opening Profile</h2>
          </div>
        </div>

        <p class="text-xs text-slate-600">
          Ask the caller for their <strong>Full Name</strong> and <strong>Date of Birth</strong> (DD/MM/YYYY or YYYY-MM-DD) to unlock their profile and booking history.
        </p>

        <form method="POST" action="call-centre.php" class="grid grid-cols-1 md:grid-cols-3 gap-4 items-end">
          <!-- [US-24a AC2] Caller identity verification form (Full Name + DoB) -->
          <input type="hidden" name="action" value="verify_caller">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Caller Full Name *</label>
            <input
              type="text"
              name="verify_name"
              placeholder="e.g. Oliver Bennett"
              class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white"
              required
            >
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Date of Birth *</label>
            <input
              type="text"
              name="verify_secondary"
              placeholder="e.g. 15/05/1995"
              class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white"
              required
            >
          </div>
          <div>
            <button
              type="submit"
              class="w-full h-11 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold transition cursor-pointer"
            >
              Verify &amp; Open Profile →
            </button>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <!-- STEP 2B: Account Not Found -> Quick Create Active Account (US-24b) -->
    <?php if ($showQuickCreate && empty($actingCustomer)): ?>
      <section class="rounded-2xl bg-white border border-slate-300 p-6 shadow-xs space-y-4">
        <div>
          <span class="font-mono text-[10px] uppercase tracking-widest text-emerald-700 font-bold">Step 2 · New Customer</span>
          <h2 class="text-lg font-extrabold text-slate-900">No Account Found - Quick Create Active Account</h2>
          <p class="text-xs text-slate-600 mt-1">
            Register the caller with an immediately Active account and send a default temporary password by Email/SMS.
          </p>
        </div>

        <form method="POST" action="call-centre.php" class="grid grid-cols-1 md:grid-cols-2 gap-4">
          <!-- [US-24b AC1/AC2] Quick-create Active customer account form for new callers -->
          <input type="hidden" name="action" value="quick_create_customer">
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Full Name *</label>
            <input
              type="text"
              name="full_name"
              value="<?= htmlspecialchars($quickCreateValues['full_name']) ?>"
              placeholder="e.g. Amelia Watson"
              class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white"
              required
            >
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Email Address *</label>
            <input
              type="email"
              name="email"
              value="<?= htmlspecialchars($quickCreateValues['email']) ?>"
              placeholder="e.g. amelia@example.com"
              class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white"
              required
            >
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Phone Number *</label>
            <input
              type="text"
              name="phone"
              value="<?= htmlspecialchars($quickCreateValues['phone']) ?>"
              placeholder="e.g. +44 7700 900999"
              class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white"
              required
            >
          </div>
          <div>
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Date of Birth (DD/MM/YYYY) *</label>
            <input
              type="text"
              name="dob"
              value="<?= htmlspecialchars($quickCreateValues['dob']) ?>"
              placeholder="e.g. 22/04/1994"
              class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white"
              required
            >
          </div>
          <div class="md:col-span-2">
            <label class="block text-xs font-bold text-slate-700 mb-1.5">Home / Contact Address (Optional)</label>
            <input
              type="text"
              name="address"
              value="<?= htmlspecialchars($quickCreateValues['address']) ?>"
              placeholder="e.g. 14 Kensington High Street, London"
              class="w-full h-11 px-3.5 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white"
            >
          </div>
          <div class="md:col-span-2 flex justify-end pt-1">
            <button
              type="submit"
              class="h-11 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold transition cursor-pointer"
            >
              Create Active Account &amp; Dispatch Password →
            </button>
          </div>
        </form>
      </section>
    <?php endif; ?>

    <!-- STEP 3: Verified Customer Profile & Booking History + Book CTA -->
    <?php if (!empty($actingCustomer)): ?>
      <?php
        $custDobDisplay = !empty($actingCustomer['dob']) ? date('d/m/Y', strtotime($actingCustomer['dob'])) : 'Not set';
        $custCardMasked = 'None on file';
        if (!empty($actingCustomer['card_number'])) {
            $digits = preg_replace('/\D/', '', $actingCustomer['card_number']);
            $last4 = strlen($digits) >= 4 ? substr($digits, -4) : $actingCustomer['card_number'];
            $custCardMasked = '•••• ' . $last4;
        }
      ?>
      <section class="rounded-2xl bg-white border border-emerald-300 p-6 shadow-xs space-y-5">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 pb-4">
          <div>
            <span class="font-mono text-[10px] uppercase tracking-widest text-emerald-700 font-bold">
              Verified Caller Profile
            </span>
            <h2 class="text-xl font-extrabold text-slate-900 mt-0.5">
              <?= htmlspecialchars($actingCustomer['full_name']) ?>
            </h2>
            <p class="text-xs text-slate-600 mt-0.5">
              <?= htmlspecialchars($actingCustomer['email']) ?> · <?= htmlspecialchars($actingCustomer['phone'] ?: 'No phone') ?>
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-2.5">
            <a
              href="call-centre.php?action=clear_customer"
              class="px-4 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-700 text-xs font-bold hover:bg-slate-50 transition"
            >
              Switch Customer
            </a>
            <a
              href="call-centre.php?action=start_booking"
              class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-bold transition shadow-xs"
            >
              Book for this Customer →
            </a>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
          <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <span class="block text-[10px] font-mono uppercase tracking-wider text-slate-500">Date of Birth</span>
            <strong class="text-sm text-slate-900 mt-0.5 block"><?= htmlspecialchars($custDobDisplay) ?></strong>
          </div>
          <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <span class="block text-[10px] font-mono uppercase tracking-wider text-slate-500">Address</span>
            <strong class="text-sm text-slate-900 mt-0.5 block"><?= htmlspecialchars($actingCustomer['address'] ?: 'Not set') ?></strong>
          </div>
          <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200">
            <span class="block text-[10px] font-mono uppercase tracking-wider text-slate-500">Saved Card (Masked)</span>
            <strong class="text-sm font-mono text-slate-900 mt-0.5 block"><?= htmlspecialchars($custCardMasked) ?></strong>
          </div>
        </div>

        <!-- Booking History -->
        <div class="space-y-3">
          <div class="flex items-center justify-between">
            <h3 class="text-sm font-extrabold text-slate-900">
              Booking History (<?= count($customerBookings) ?>)
            </h3>
          </div>

          <?php if (empty($customerBookings)): ?>
            <p class="text-xs text-slate-500 bg-slate-50 border border-slate-200 rounded-xl p-4">
              No previous bookings found for this customer.
            </p>
          <?php else: ?>
            <div class="overflow-x-auto border border-slate-200 rounded-xl">
              <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 text-slate-500 font-mono uppercase text-[10px]">
                  <tr>
                    <th class="px-4 py-2.5">Ref</th>
                    <th class="px-4 py-2.5">Service &amp; Vehicle</th>
                    <th class="px-4 py-2.5">Route</th>
                    <th class="px-4 py-2.5">Schedule</th>
                    <th class="px-4 py-2.5">Total</th>
                    <th class="px-4 py-2.5">Status</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                  <?php foreach ($customerBookings as $bk): ?>
                    <tr class="hover:bg-slate-50/70">
                      <td class="px-4 py-2.5 font-mono font-bold text-slate-900"><?= htmlspecialchars($bk['ref']) ?></td>
                      <td class="px-4 py-2.5 text-slate-700"><?= htmlspecialchars($bk['serviceTitle'] ?: $bk['vehicleType']) ?></td>
                      <td class="px-4 py-2.5 text-slate-600"><?= htmlspecialchars($bk['pickup']) ?> → <?= htmlspecialchars($bk['dropoff']) ?></td>
                      <td class="px-4 py-2.5 text-slate-600"><?= htmlspecialchars($bk['schedule']) ?></td>
                      <td class="px-4 py-2.5 font-mono font-bold text-slate-900">£<?= number_format((float)$bk['totalPayable'], 2) ?></td>
                      <td class="px-4 py-2.5">
                        <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-800 font-mono text-[10px] font-bold">
                          <?= htmlspecialchars($bk['status']) ?>
                        </span>
                      </td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          <?php endif; ?>
        </div>
      </section>
    <?php endif; ?>
  </main>

</body>
</html>
