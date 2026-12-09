<?php
$activeService = $activeService ?? ($_GET['service'] ?? 'self_drive');
if (!in_array($activeService, ['self_drive', 'chauffeur'], true)) {
    $activeService = 'self_drive';
}
$isSelfDrive = ($activeService === 'self_drive');
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>ECar Platform — Centralised Private-Hire Booking Portal</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/ecar-favicon.svg">
  
  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  
  <!-- Google Fonts: Manrope, Playfair Display, DM Mono, Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@300;400;500&family=Manrope:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

  <!-- Enterprise / ECar Luxury Design System Tokens -->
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
  <link rel="stylesheet" href="assets/CSS/style.css">
</head>
<body class="bg-slate-100 text-enterprise-slate antialiased font-sans enterprise-hero-viewport">
<?php
  $isStaffHeader = !empty($_SESSION['staff']) && ($_SESSION['staff']['role'] ?? '') === 'staff';
  $staffHeader = $_SESSION['staff'] ?? null;
  $actingCustHeader = $_SESSION['acting_customer'] ?? null;
?>

  <!-- ========================================================
       AUREN LUXURY EXECUTIVE HEADER (FIGMA IMPORT)
       Translucent Obsidian glass with Diamond Brandmark & Dual Service
       ======================================================== -->
  <header class="auren-header-glass text-white sticky top-0 z-40 shadow-2xl transition-all">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-8 h-20 flex items-center justify-between gap-4">
      
      <!-- Brand Logo: Diamond mark + ECAR (+ Staff Context Pill when in Call Centre Mode) -->
      <div class="flex items-center gap-3 min-w-0">
        <a href="hero-ev.php" class="flex items-center gap-3 group text-white shrink-0">
          <div class="brand-mark border-white/80 group-hover:border-emerald-400 transition-colors">
            <span class="font-bold">E</span>
          </div>
          <span class="text-xs sm:text-sm font-black tracking-[0.28em] text-white">ECAR</span>
        </a>
        <?php if ($isStaffHeader): ?>
          <div class="hidden lg:flex items-center gap-2 ml-2 px-3 py-1 rounded-full bg-emerald-950/70 border border-emerald-500/35 text-[11px] truncate">
            <span class="font-mono font-bold uppercase tracking-wider text-emerald-300">Call Centre</span>
            <span class="text-white/30">|</span>
            <span class="text-slate-200">Staff: <strong class="text-white"><?= htmlspecialchars($staffHeader['full_name'] ?? 'Staff') ?></strong></span>
            <span class="text-white/30">|</span>
            <?php if (!empty($actingCustHeader)): ?>
              <span class="text-emerald-200 truncate">Booking for: <strong class="text-white"><?= htmlspecialchars($actingCustHeader['full_name'] ?? 'Customer') ?></strong></span>
            <?php else: ?>
              <span class="text-amber-300 font-semibold">No caller selected</span>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Right Actions: Why ECAR, Special Offers, Register & Sign In (or Staff Desk) -->
      <div class="flex items-center gap-3 shrink-0">
        <?php if (!$isStaffHeader): ?>
          <a href="hero-ev.php#reviewsSection" class="hidden md:inline-block text-xs font-semibold tracking-wider text-slate-300 hover:text-white transition-colors pr-2">
            Why ECAR
          </a>

          <span class="hidden md:inline-block h-4 w-px bg-white/25 mr-1" aria-hidden="true"></span>

          <!-- Special Offers: 15% discount -->
          <button
            type="button"
            id="btnSpecialOffersPromo"
            class="hidden sm:flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-950/80 border border-emerald-500/40 text-emerald-300 font-mono text-[11px] font-bold hover:bg-emerald-900 transition-all cursor-pointer"
            title="Click to view 15% Online Discount Offer"
          >
            <span>Offer</span>
            <span class="text-white">-15%</span>
          </button>
        <?php endif; ?>

        <!-- Sign In / Register / User Account Dropdown / Staff Desk -->
        <?php if ($isStaffHeader): ?>
          <div class="flex items-center gap-2 shrink-0">
            <a
              href="admin.php"
              class="px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold text-xs tracking-wider transition-all border border-white/25 shrink-0 cursor-pointer"
            >
              Back Office
            </a>
            <a
              href="call-centre.php"
              class="px-3.5 py-1.5 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs tracking-wider transition-all shadow-md shrink-0 cursor-pointer"
            >
              <?= !empty($actingCustHeader) ? 'Switch Customer' : 'Call Centre Desk →' ?>
            </a>
            <a
              href="login.php?action=logout&amp;redirect=hero-ev.php"
              class="px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold text-xs tracking-wider transition-all border border-white/25 shrink-0 cursor-pointer"
            >
              Sign Out
            </a>
          </div>
        <?php elseif (!empty($_SESSION['user'])): ?>
          <?php
            $u = $_SESSION['user'];
            $uName = $u['full_name'] ?? 'Member';
            $uInitial = strtoupper(substr($uName, 0, 1));
            $uDob = !empty($u['dob']) ? date('d/m/Y', strtotime($u['dob'])) : 'Not set';
            $bookingCount = (int)($bookingCount ?? 0);
          ?>
          <div class="relative shrink-0" id="userMenuWrapper">
            <button
              type="button"
              id="userMenuButton"
              class="flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 hover:bg-white/20 border border-white/20 text-white text-xs font-bold transition cursor-pointer"
            >
              <span class="w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[11px] font-extrabold">
                <?= htmlspecialchars($uInitial) ?>
              </span>
              <span class="hidden sm:inline text-emerald-300"><?= htmlspecialchars($uName) ?></span>
              <span class="text-slate-300 text-[10px]">▾</span>
            </button>

            <!-- User Info & My Bookings Dropdown -->
            <div
              id="userMenuDropdown"
              class="hidden absolute right-0 top-full mt-2 w-72 bg-white text-slate-900 rounded-2xl border border-slate-200 shadow-2xl overflow-hidden z-50"
            >
              <!-- User Info Section -->
              <div class="p-4 bg-[#F4F1EA] border-b border-slate-200 space-y-1.5">
                <p class="text-[10px] font-mono uppercase tracking-widest text-emerald-800 font-bold">Member Info</p>
                <p class="text-sm font-extrabold text-slate-900"><?= htmlspecialchars($uName) ?></p>
                <p class="text-xs text-slate-600 truncate"><?= htmlspecialchars($u['email'] ?? '') ?></p>
                <?php if (!empty($u['phone'])): ?>
                  <p class="text-xs text-slate-600">Phone: <span class="font-semibold"><?= htmlspecialchars($u['phone']) ?></span></p>
                <?php endif; ?>
                <?php if (!empty($u['address'])): ?>
                  <p class="text-xs text-slate-600">Address: <span class="font-semibold"><?= htmlspecialchars($u['address']) ?></span></p>
                <?php endif; ?>
                <p class="text-xs text-slate-600">DoB: <span class="font-semibold"><?= htmlspecialchars($uDob) ?></span></p>
                <?php if (!empty($u['card_number'])): ?>
                  <?php
                    $digits = preg_replace('/\D/', '', $u['card_number']);
                    $last4 = strlen($digits) >= 4 ? substr($digits, -4) : $u['card_number'];
                  ?>
                  <p class="text-xs text-slate-600">Card: <span class="font-mono font-semibold">•••• <?= htmlspecialchars($last4) ?></span></p>
                <?php endif; ?>
              </div>

              <!-- Menu Links -->
              <div class="p-2 space-y-1 text-xs font-bold">
                <a
                  href="my-profile.php"
                  class="flex items-center justify-between px-3 py-2.5 rounded-xl hover:bg-emerald-50 text-slate-800 hover:text-emerald-800 transition"
                >
                  <span>My Profile</span>
                  <span class="text-slate-400">→</span>
                </a>

                <a
                  href="activities.php"
                  class="flex items-center justify-between px-3 py-2.5 rounded-xl hover:bg-emerald-50 text-slate-800 hover:text-emerald-800 transition"
                >
                  <span>My Bookings</span>
                  <?php if ($bookingCount > 0): ?>
                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-mono text-[10px]"><?= $bookingCount ?></span>
                  <?php else: ?>
                    <span class="text-slate-400">→</span>
                  <?php endif; ?>
                </a>

                <a
                  href="login.php?action=logout&redirect=hero-ev.php"
                  class="flex items-center justify-between px-3 py-2.5 rounded-xl hover:bg-red-50 text-red-600 transition"
                >
                  <span>Sign Out</span>
                  <span>→</span>
                </a>
              </div>
            </div>
          </div>
        <?php else: ?>
          <div class="flex items-center gap-2 shrink-0">
            <a 
              href="login.php?mode=register&redirect=hero-ev.php"
              class="px-4 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold text-xs tracking-wider transition-all border border-white/25 shrink-0 cursor-pointer"
            >
              Sign Up
            </a>
            <a 
              href="login.php?redirect=hero-ev.php"
              id="btnNavAuth" 
              class="px-4 py-1.5 rounded-full bg-white hover:bg-slate-100 text-slate-900 font-bold text-xs tracking-wider transition-all shadow-md shrink-0 cursor-pointer"
            >
              Sign In
            </a>
          </div>
        <?php endif; ?>
      </div>

    </div>
  </header>

  <!-- ========================================================
       AUREN CINEMATIC HERO STAGE (FIGMA IMPORT)
       Maybach S-Class Cinematic Visuals with Luxury Booking Console
       ======================================================== -->
  <main class="auren-hero-cinematic relative flex flex-col justify-center py-12 sm:py-16 lg:py-20 px-4 sm:px-6 lg:px-12">
    <div class="auren-hero-photo"></div>
    <div class="auren-hero-vignette"></div>

    <!-- Hero Content-->
    <div class="relative z-20 max-w-[1380px] w-full mx-auto space-y-3 mb-6 sm:mb-8 text-center">
      <h1 class="text-4xl sm:text-6xl lg:text-7xl font-serif text-white tracking-tight leading-[0.98] mx-auto drop-shadow-md text-center">
        The city is yours.<br><span class="italic font-light text-slate-200">Drive distinction.</span>
      </h1>
    </div>

    <!-- Central Compact Reservation Card (Auren Console Card) with Floating Top-Center Pill -->
    <div class="relative z-20 w-full max-w-4xl mx-auto mt-6">
      
      <!-- SERVICE MODE SELECTOR (FLOATING CENTERED PILL STRADDLING TOP EDGE) -->
      <div class="absolute left-1/2 -translate-x-1/2 -top-6 z-30">
        <div class="inline-flex items-center gap-1 p-1.5 rounded-2xl bg-enterprise-black/95 backdrop-blur-md border border-white/15 shadow-2xl" role="tablist" aria-label="Booking service type">
          <!-- [US-09a AC1] Hire without Driver tab is disabled for customers under 17 -->
          <button
            type="button"
            id="serviceBoxSelfDrive"
            <?= !empty($isUnder17) ? 'disabled title="Customers under 17 cannot access Hire without Driver"' : 'data-service-trigger="self_drive"' ?>
            role="tab"
            aria-selected="<?= $isSelfDrive ? 'true' : 'false' ?>"
            class="px-5 sm:px-7 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold tracking-wide transition-all whitespace-nowrap <?= !empty($isUnder17) ? 'text-slate-500 opacity-50 cursor-not-allowed' : ($isSelfDrive ? 'bg-white text-slate-900 shadow-sm cursor-pointer' : 'text-slate-300 hover:text-white cursor-pointer') ?>"
          >
            Self-Drive Rental
          </button>

          <button
            type="button"
            id="serviceBoxChauffeur"
            data-service-trigger="chauffeur"
            role="tab"
            aria-selected="<?= !$isSelfDrive ? 'true' : 'false' ?>"
            class="px-5 sm:px-7 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold tracking-wide transition-all cursor-pointer whitespace-nowrap <?= !$isSelfDrive ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-300 hover:text-white' ?>"
          >
            Chauffeur Drive
          </button>
        </div>
      </div>

      <div class="auren-console-card px-6 pb-6 pt-11 sm:px-8 sm:pb-8 sm:pt-12 lg:px-9 lg:pb-9 lg:pt-12 shadow-2xl">

      <?php if (!empty($isUnder17)): ?>
        <div class="mb-4 px-4 py-2.5 rounded-xl bg-amber-50 border border-amber-200 text-xs font-semibold text-amber-900">
          Customers under 17 cannot access Hire without Driver (Self-Drive). Hire with Driver (Chauffeur Drive) is available for your journey.
        </div>
      <?php endif; ?>

      <!-- PANEL 1: "BOOK A JOURNEY" (SELF-DRIVE - DEFAULT) -->
      <div id="panelBookJourney" data-service-panel="self_drive" class="space-y-4 <?= $isSelfDrive ? '' : 'hidden' ?>">
        
        <!-- Main Form (Car Rental Standard: Method GET to booking.php) -->
        <form id="formSelfDrive" action="booking.php" method="GET" class="space-y-4">
          <input type="hidden" name="service" value="self_drive">
          <input type="hidden" name="pickup_date" id="inputPickupDate" value="<?= htmlspecialchars($pickupDate) ?>">
          <input type="hidden" name="pickup_time" id="inputPickupTime" value="<?= htmlspecialchars($pickupTime) ?>">
          <input type="hidden" name="return_date" id="inputReturnDate" value="<?= htmlspecialchars($returnDate) ?>">
          <input type="hidden" name="return_time" id="inputReturnTime" value="<?= htmlspecialchars($returnTime) ?>">

          <!-- Row 2: Unified Rental Time + Car Size + Action Button (inline on form) -->
          <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">

            <!-- Col 1: Unified Rental Time Picker (col-span-6) -->
            <div class="md:col-span-6 relative md:border-r md:border-slate-300/80 md:pr-4">
              <button
                type="button"
                id="rentalTimeTrigger"
                data-open-rental-modal
                class="w-full text-left py-2 rounded-xl hover:bg-black/5 transition-colors flex items-center gap-3.5 cursor-pointer px-2"
              >
                <span class="w-11 h-11 rounded-xl bg-black/5 text-slate-700 flex items-center justify-center shrink-0">
                  <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                  </svg>
                </span>
                <div class="min-w-0">
                  <span class="block text-xs sm:text-sm font-medium text-slate-500">Rental Time</span>
                  <strong data-rental-display id="rentalTimeDisplay" class="block text-base sm:text-lg font-extrabold text-slate-900 truncate">
                    13:00, <?= date('d/m') ?> - 10:00, <?= date('d/m', strtotime('+1 day')) ?>
                  </strong>
                </div>
              </button>
            </div>

            <!-- Col 2: Car Size Selector (col-span-3) -->
            <div class="md:col-span-3 px-2 py-1">
              <label for="carSizeSelect" class="block text-xs sm:text-sm font-medium text-slate-500">
                Car Size
              </label>
              <select
                id="carSizeSelect"
                name="car_size"
                class="w-full bg-transparent text-base sm:text-lg font-extrabold text-slate-900 focus:outline-none cursor-pointer py-0.5"
              >
                <option value="all" <?= ($carSize ?? 'all') === 'all' ? 'selected' : '' ?>>All Sizes</option>
                <option value="saloon" <?= ($carSize ?? 'all') === 'saloon' ? 'selected' : '' ?>>Saloon (4 Seats)</option>
                <option value="estate" <?= ($carSize ?? 'all') === 'estate' ? 'selected' : '' ?>>Estate (4 Seats+)</option>
                <option value="mpv" <?= ($carSize ?? 'all') === 'mpv' ? 'selected' : '' ?>>MPV (7-8 Seats)</option>
                <option value="ev" <?= ($carSize ?? 'all') === 'ev' ? 'selected' : '' ?>>Electric EV</option>
                <option value="vip" <?= ($carSize ?? 'all') === 'vip' ? 'selected' : '' ?>>VIP Luxury</option>
              </select>
            </div>

            <!-- Col 3: Direct Action CTA Button (col-span-3) -->
            <div class="md:col-span-3">
              <button 
                id="btnGetQuote"
                type="submit" 
                class="w-full h-14 px-4 auren-cta-btn font-extrabold text-sm uppercase tracking-wider rounded-xl transition-all shadow-md hover:shadow-lg flex items-center justify-center gap-1.5 cursor-pointer"
              >
                <span>Search Cars →</span>
              </button>
            </div>

          </div>

          <p id="selfDriveDateError" class="hidden text-xs font-semibold text-red-600">
            Return date &amp; time must be after pick-up date &amp; time.
          </p>
        </form>

      </div>

      <!-- PANEL 2: "CHAUFFEUR DRIVE" (SYNCHRONIZED UNIFIED SEARCH FORM) -->
      <div id="panelChauffeurDrive" data-service-panel="chauffeur" class="space-y-4 <?= !$isSelfDrive ? '' : 'hidden' ?>">

        <?php $activeChauffeurTab = $chauffeurTab ?? 'airport'; ?>

        <!-- 4 Sub-Tabs: Airport | Hotel & City | Daily Hire (8h) | Long Journey -->
        <div class="flex flex-wrap rounded-xl overflow-hidden border border-slate-200 bg-slate-900 text-white font-bold text-xs sm:text-sm">
          <button
            type="button"
            data-chauffeur-tab="airport"
            class="flex-1 py-2.5 px-3 text-center transition whitespace-nowrap cursor-pointer <?= $activeChauffeurTab === 'airport' ? 'bg-white text-slate-950 font-extrabold' : 'text-slate-300 hover:text-white hover:bg-slate-800' ?>"
          >
            Airport &amp; Meet &amp; Greet
          </button>
          <button
            type="button"
            data-chauffeur-tab="hotel"
            class="flex-1 py-2.5 px-3 text-center transition whitespace-nowrap cursor-pointer <?= $activeChauffeurTab === 'hotel' ? 'bg-white text-slate-950 font-extrabold' : 'text-slate-300 hover:text-white hover:bg-slate-800' ?>"
          >
            Hotel &amp; City
          </button>
          <button
            type="button"
            data-chauffeur-tab="daily"
            class="flex-1 py-2.5 px-3 text-center transition whitespace-nowrap cursor-pointer <?= $activeChauffeurTab === 'daily' ? 'bg-white text-slate-950 font-extrabold' : 'text-slate-300 hover:text-white hover:bg-slate-800' ?>"
          >
            Daily Hire (8h)
          </button>
          <button
            type="button"
            data-chauffeur-tab="long_journey"
            class="flex-1 py-2.5 px-3 text-center transition whitespace-nowrap cursor-pointer <?= $activeChauffeurTab === 'long_journey' ? 'bg-white text-slate-950 font-extrabold' : 'text-slate-300 hover:text-white hover:bg-slate-800' ?>"
          >
            Long Journey
          </button>
        </div>

        <!-- Unified Chauffeur Search Form (Same layout as Self-Drive) -->
        <form id="formChauffeurDrive" action="booking.php" method="GET" class="space-y-4">
          <input type="hidden" name="service" value="chauffeur">
          <input type="hidden" name="chauffeur_type" id="inputChauffeurType" value="<?= htmlspecialchars($activeChauffeurTab) ?>">
          <input type="hidden" name="pickup_date" id="chaufPickupDate" value="<?= htmlspecialchars($pickupDate) ?>">
          <input type="hidden" name="pickup_time" id="chaufPickupTime" value="<?= htmlspecialchars($pickupTime) ?>">
          <input type="hidden" name="return_date" id="chaufReturnDate" value="<?= htmlspecialchars($returnDate) ?>">
          <input type="hidden" name="return_time" id="chaufReturnTime" value="<?= htmlspecialchars($returnTime) ?>">

          <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">

            <!-- Col 1: Unified Rental Time Picker (col-span-6) -->
            <div class="md:col-span-6 relative md:border-r md:border-slate-300/80 md:pr-4">
              <button
                type="button"
                data-open-rental-modal
                class="w-full text-left py-2 rounded-xl hover:bg-black/5 transition-colors flex items-center gap-3.5 cursor-pointer px-2"
              >
                <span class="w-11 h-11 rounded-xl bg-black/5 text-slate-700 flex items-center justify-center shrink-0">
                  <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                    <line x1="16" y1="2" x2="16" y2="6"></line>
                    <line x1="8" y1="2" x2="8" y2="6"></line>
                    <line x1="3" y1="10" x2="21" y2="10"></line>
                  </svg>
                </span>
                <div class="min-w-0">
                  <span class="block text-xs sm:text-sm font-medium text-slate-500">Chauffeur Schedule</span>
                  <strong data-rental-display class="block text-base sm:text-lg font-extrabold text-slate-900 truncate">
                    13:00, <?= date('d/m') ?> - 10:00, <?= date('d/m', strtotime('+1 day')) ?>
                  </strong>
                </div>
              </button>
            </div>

            <!-- Col 2: Car Size Selector (col-span-3) -->
            <div class="md:col-span-3 px-2 py-1">
              <label for="chaufCarSizeSelect" class="block text-xs sm:text-sm font-medium text-slate-500">
                Car Size
              </label>
              <select
                id="chaufCarSizeSelect"
                name="car_size"
                class="w-full bg-transparent text-base sm:text-lg font-extrabold text-slate-900 focus:outline-none cursor-pointer py-0.5"
              >
                <option value="all">All Sizes</option>
                <option value="saloon">Saloon (4 Seats)</option>
                <option value="estate">Estate (4 Seats+)</option>
                <option value="mpv">MPV (7-8 Seats)</option>
                <option value="ev">Electric EV</option>
                <option value="vip">VIP Luxury</option>
              </select>
            </div>

            <!-- Col 3: Direct Action CTA Button (col-span-3) -->
            <div class="md:col-span-3">
              <button
                type="submit"
                class="w-full h-14 px-4 auren-cta-btn font-extrabold text-sm uppercase tracking-wider rounded-xl transition-all shadow-md hover:shadow-lg flex items-center justify-center gap-1.5 cursor-pointer"
              >
                <span>Search Cars →</span>
              </button>
            </div>

          </div>
        </form>

      </div>

      </div>
    </div>

  </main>

  <!-- ========================================================
       FLOATING HOTLINE CALL BUTTON 
       ======================================================== -->
  <aside class="fixed bottom-6 right-6 z-50">
    <a href="tel:02079460990" 
       title="Call Centre 24/7: 020 7946 0990"
       class="group relative flex items-center gap-3 bg-enterprise-black/95 hover:bg-black backdrop-blur-md text-white border border-white/20 hover:border-emerald-500/60 p-2 sm:pr-4 rounded-full shadow-2xl hover:shadow-[0_10px_30px_rgba(0,122,83,0.4)] transition-all duration-300 transform hover:-translate-y-1">
      <div class="relative w-11 h-11 rounded-full bg-enterprise-green flex items-center justify-center text-white text-lg shadow-md group-hover:scale-105 transition-transform">
        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-60"></span>
        <span>📞</span>
        <span class="absolute top-0 right-0 w-3 h-3 bg-red-500 border-2 border-enterprise-black rounded-full"></span>
      </div>
      <div class="hidden sm:flex flex-col text-left">
        <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider flex items-center gap-1">
          <span class="w-1.5 h-1.5 rounded-full bg-red-500 animate-pulse"></span>
          Call Centre 24/7
        </span>
        <span class="text-xs font-mono font-extrabold text-emerald-400 group-hover:text-white transition-colors">
          020 7946 0990
        </span>
      </div>
    </a>
  </aside>
    <!-- ========================================================
       SECTION 1: AUREN VALUE PROPOSITIONS STRIP
       Highlights 4 Core Value Propositions (US-11b, US-21a)
       ======================================================== -->
  <section class="bg-white border-b border-slate-200 py-6 px-4 sm:px-6 relative z-10 shadow-xs">
    <div class="max-w-[1400px] mx-auto grid grid-cols-2 md:grid-cols-4 gap-4 sm:gap-6">
      
      <!-- Perk 1: 15% Automatic Discount -->
      <div class="flex items-start gap-3.5 p-3 rounded-xl hover:bg-slate-50 transition-colors">
        <div class="w-10 h-10 rounded-xl bg-slate-900 text-emerald-400 border border-slate-800 flex items-center justify-center font-serif text-sm shrink-0 shadow-inner">
          <span class="font-bold">15%</span>
        </div>
        <div>
          <h4 class="text-xs sm:text-sm font-extrabold text-slate-900">15% Online Discount</h4>
          <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">Deducted automatically before 20% VAT on all online bookings.</p>
        </div>
      </div>

      <!-- Perk 2: 10-Min Price Lock -->
      <div class="flex items-start gap-3.5 p-3 rounded-xl hover:bg-slate-50 transition-colors">
        <div class="w-10 h-10 rounded-xl bg-slate-900 text-emerald-400 border border-slate-800 flex items-center justify-center font-mono text-xs font-bold shrink-0 shadow-inner">
          <span>10m</span>
        </div>
        <div>
          <h4 class="text-xs sm:text-sm font-extrabold text-slate-900">10-Min Price Lock</h4>
          <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">Guaranteed fixed tariff held for 10 minutes during checkout.</p>
        </div>
      </div>

      <!-- Perk 3: 100% TfL Licensed -->
      <div class="flex items-start gap-3.5 p-3 rounded-xl hover:bg-slate-50 transition-colors">
        <div class="w-10 h-10 rounded-xl bg-slate-900 text-emerald-400 border border-slate-800 flex items-center justify-center font-mono text-[10px] font-bold shrink-0 shadow-inner uppercase">
          <span>TfL</span>
        </div>
        <div>
          <h4 class="text-xs sm:text-sm font-extrabold text-slate-900">TfL Licensed & Insured</h4>
          <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">TfL licensed private hire operator with vetted chauffeurs.</p>
        </div>
      </div>

      <!-- Perk 4: 24h Free Cancellation -->
      <div class="flex items-start gap-3.5 p-3 rounded-xl hover:bg-slate-50 transition-colors">
        <div class="w-10 h-10 rounded-xl bg-slate-900 text-emerald-400 border border-slate-800 flex items-center justify-center font-mono text-xs font-bold shrink-0 shadow-inner">
          <span>24h</span>
        </div>
        <div>
          <h4 class="text-xs sm:text-sm font-extrabold text-slate-900">24h Free Cancellation</h4>
          <p class="text-[11px] text-slate-500 mt-0.5 leading-snug">Full refund if cancelled at least 24 hours prior to pickup.</p>
        </div>
      </div>

    </div>
  </section>

  <!-- ========================================================
       SECTION 2A: SELF-DRIVE VEHICLES (Hire without Driver)
       ======================================================== -->
    <section class="bg-white py-12 sm:py-14 px-4 sm:px-6 border-b border-slate-200">
      <div class="max-w-[1400px] mx-auto space-y-7">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
          <div>
            <span class="text-xs font-mono font-bold uppercase tracking-widest text-emerald-600">
              HIRE WITHOUT DRIVER · SELF-DRIVE
            </span>
            <h2 class="font-serif text-2xl sm:text-3xl font-bold text-[#101513] mt-1">
              Top Rated Self-Drive Vehicles
            </h2>
          </div>
        </div>

        <?php if (!empty($isUnder17)): ?>
          <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 flex flex-col justify-between gap-4">
            <p class="text-sm font-semibold text-amber-950">
              Hire without Driver (Self-Drive) is unavailable for customers under 17.
            </p>
          </div>
        <?php elseif (!empty($selfDriveFleet)): ?>
          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6">
            <?php foreach ($selfDriveFleet as $idx => $car): ?>
              <?php
                // [US-09a AC5] Flag the highest-rated recommended vehicle.
            $isTopRated = ($recommendedSelfDriveCar && $car['id'] === $recommendedSelfDriveCar['id']) || $idx === 0;
                $sdDetailUrl = 'car-detail.php?car_id=' . urlencode($car['id']) . '&service=self_drive&from=home&' . $homeScheduleQueryParams;
                $sdBookUrl = 'booking.php?step=2&service=self_drive&car_id=' . urlencode($car['id']) . '&' . $homeScheduleQueryParams;
              ?>
              <article class="bg-white border border-slate-200 rounded-2xl overflow-hidden flex flex-col justify-between hover:border-emerald-600/50 transition shadow-xs">
                <div>
                  <a href="<?= htmlspecialchars($sdDetailUrl) ?>" class="block aspect-[16/10] bg-slate-100 overflow-hidden relative">
                    <img
                      src="<?= htmlspecialchars($car['image']) ?>"
                      alt="<?= htmlspecialchars($car['name']) ?>"
                      class="w-full h-full object-cover"
                      loading="lazy"
                    />
                    <?php if ($isTopRated): ?>
                      <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-slate-900/85 text-white font-mono text-[10px] font-bold uppercase tracking-wider">
                        Recommended
                      </span>
                    <?php endif; ?>
                    <span class="absolute top-3 right-3 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-900 border border-amber-200 font-mono text-xs font-bold">
                      ★ <?= number_format((float)($car['rating'] ?? 4.80), 2) ?>
                    </span>
                  </a>
                  <div class="p-4 space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                      <h3 class="text-base font-bold text-[#101513] leading-snug">
                        <a href="<?= htmlspecialchars($sdDetailUrl) ?>" class="hover:text-emerald-700 transition">
                          <?= htmlspecialchars($car['name']) ?>
                        </a>
                      </h3>
                      <span class="text-[10px] font-mono uppercase text-slate-500 shrink-0 pt-0.5"><?= htmlspecialchars($car['category']) ?></span>
                    </div>
                    <p class="text-xs text-slate-500 font-medium">
                      <?= (int)$car['seats'] ?> Seats · <?= (int)($car['bootLitres'] ?? 500) ?> L Boot · <?= htmlspecialchars($car['classBadge']) ?>
                    </p>
                  </div>
                </div>

                <div class="px-4 pb-4 pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                  <div class="whitespace-nowrap">
                    <strong class="text-base font-mono font-bold text-[#101513]">£<?= number_format((float)$car['netPrice'], 2) ?></strong>
                    <span class="text-xs text-slate-500">/hr</span>
                  </div>
                  <a
                    href="<?= htmlspecialchars($sdBookUrl) ?>"
                    class="h-9 px-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs inline-flex items-center justify-center transition whitespace-nowrap"
                  >
                    Book Self-Drive →
                  </a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 flex flex-col justify-between gap-4">
            <p class="text-sm font-semibold text-amber-950">
              No Self-Drive vehicles are available for the selected schedule.
            </p>
            <a href="booking.php?step=1&amp;service=self_drive&amp;<?= htmlspecialchars($homeScheduleQueryParams) ?>" class="h-10 px-4 rounded-xl bg-amber-900 text-white font-bold text-xs inline-flex items-center justify-center self-start">
              Check Alternative Times →
            </a>
          </div>
        <?php endif; ?>
      </div>
    </section>

  <!-- ========================================================
       SECTION 2B: CHAUFFEUR VEHICLES (Hire with Driver)
       ======================================================== -->
    <section class="bg-[#f8faf9] py-12 sm:py-14 px-4 sm:px-6 border-b border-slate-200">
      <div class="max-w-[1400px] mx-auto space-y-7">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
          <div>
            <span class="text-xs font-mono font-bold uppercase tracking-widest text-emerald-600">
              HIRE WITH DRIVER · CHAUFFEUR
            </span>
            <h2 class="font-serif text-2xl sm:text-3xl font-bold text-[#101513] mt-1">
              Top Rated Chauffeur Vehicles
            </h2>
          </div>
        </div>

        <?php if (!empty($popularChauffeurFleet)): ?>
          <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <?php foreach ($popularChauffeurFleet as $idx => $car): ?>
              <?php
                $isTopRated = ($recommendedChauffeurCar && $car['id'] === $recommendedChauffeurCar['id']) || $idx === 0;
                $chDetailUrl = 'car-detail.php?car_id=' . urlencode($car['id']) . '&service=chauffeur&from=home&' . $homeScheduleQueryParams;
                $chBookUrl = 'booking.php?step=2&service=chauffeur&car_id=' . urlencode($car['id']) . '&' . $homeScheduleQueryParams;
              ?>
              <article class="bg-white border border-slate-200 rounded-2xl overflow-hidden flex flex-col justify-between hover:border-emerald-600/50 transition shadow-xs">
                <div>
                  <a href="<?= htmlspecialchars($chDetailUrl) ?>" class="block aspect-[16/10] bg-slate-100 overflow-hidden relative">
                    <img
                      src="<?= htmlspecialchars($car['image']) ?>"
                      alt="<?= htmlspecialchars($car['name']) ?>"
                      class="w-full h-full object-cover"
                      loading="lazy"
                    />
                    <?php if ($isTopRated): ?>
                      <span class="absolute top-3 left-3 px-2.5 py-1 rounded-lg bg-emerald-700 text-white font-mono text-[10px] font-bold uppercase tracking-wider">
                        Recommended
                      </span>
                    <?php endif; ?>
                    <span class="absolute top-3 right-3 px-2.5 py-1 rounded-lg bg-amber-50 text-amber-900 border border-amber-200 font-mono text-xs font-bold">
                      ★ <?= number_format((float)($car['rating'] ?? 4.80), 2) ?>
                    </span>
                  </a>
                  <div class="p-5 space-y-1.5">
                    <div class="flex items-start justify-between gap-2">
                      <h3 class="text-lg font-bold text-[#101513] leading-snug">
                        <a href="<?= htmlspecialchars($chDetailUrl) ?>" class="hover:text-emerald-700 transition">
                          <?= htmlspecialchars($car['name']) ?>
                        </a>
                      </h3>
                      <span class="text-[11px] font-mono uppercase text-slate-500 shrink-0 pt-1"><?= htmlspecialchars($car['category']) ?></span>
                    </div>
                    <p class="text-xs text-slate-500 font-medium">
                      <?= (int)$car['seats'] ?> Passengers · <?= (int)($car['bootLitres'] ?? 500) ?> L Boot · Chauffeur Included
                    </p>
                  </div>
                </div>

                <div class="px-5 pb-5 pt-3 border-t border-slate-100 flex items-center justify-between gap-3">
                  <div class="whitespace-nowrap">
                    <strong class="text-lg font-mono font-bold text-[#101513]">£<?= number_format((float)($car['chauffeurNetPrice'] ?? $car['netPrice']), 2) ?></strong>
                    <span class="text-xs text-slate-500">/hr</span>
                  </div>
                  <a
                    href="<?= htmlspecialchars($chBookUrl) ?>"
                    class="h-10 px-5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs inline-flex items-center justify-center transition whitespace-nowrap"
                  >
                    Book Chauffeur →
                  </a>
                </div>
              </article>
            <?php endforeach; ?>
          </div>
        <?php else: ?>
          <div class="rounded-2xl border border-amber-200 bg-amber-50 p-6 flex flex-col justify-between gap-4">
            <p class="text-sm font-semibold text-amber-950">
              No Chauffeur vehicles are available for the selected schedule.
            </p>
            <a href="booking.php?step=1&amp;service=chauffeur&amp;<?= htmlspecialchars($homeScheduleQueryParams) ?>" class="h-10 px-4 rounded-xl bg-amber-900 text-white font-bold text-xs inline-flex items-center justify-center self-start">
              Check Alternative Times →
            </a>
          </div>
        <?php endif; ?>
      </div>
    </section>

  <!-- FOOTER -->
  <?php include __DIR__ . '/partials/footer.html.php'; ?>

  <!-- ========================================================
       RENTAL TIME PICKER MODAL
       ======================================================== -->
  <div id="rentalTimeModal" class="hidden fixed inset-0 z-50 bg-black/60 backdrop-blur-xs flex items-center justify-center p-4">
    <div class="w-full max-w-3xl bg-white rounded-2xl shadow-2xl overflow-hidden">

      <!-- Modal Header -->
      <div class="px-6 py-4 bg-[#141a18] text-white flex items-center justify-between gap-4">
        <div>
          <p class="text-[10px] font-mono uppercase tracking-widest text-emerald-400">ECAR SCHEDULE</p>
          <h2 class="text-lg font-serif font-semibold">Select Rental Dates &amp; Times</h2>
        </div>
        <button type="button" id="btnCloseRentalModal" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white flex items-center justify-center text-sm cursor-pointer">
          ✕
        </button>
      </div>

      <!-- 2-Month Calendar Grid -->
      <div class="p-6 space-y-6">
        <div class="flex items-center justify-between">
          <button type="button" id="btnCalPrev" class="w-9 h-9 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold flex items-center justify-center cursor-pointer">
            ‹
          </button>
          <span class="text-xs font-mono text-slate-500">Click pick-up date, then return date</span>
          <button type="button" id="btnCalNext" class="w-9 h-9 rounded-xl border border-slate-200 hover:bg-slate-100 text-slate-700 font-bold flex items-center justify-center cursor-pointer">
            ›
          </button>
        </div>

        <div id="calendarMonthsContainer" class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Rendered dynamically by hero-ev.js -->
        </div>

        <!-- Pick-up & Return Time Selectors -->
        <div class="grid grid-cols-1 sm:grid-cols-11 gap-3 items-center pt-4 border-t border-slate-100">
          <div class="sm:col-span-5 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70">
            <label for="modalPickupTime" class="block text-[11px] font-medium text-slate-500 mb-0.5">Pick-up Time</label>
            <select id="modalPickupTime" class="w-full bg-transparent text-sm font-bold text-slate-900 focus:outline-none cursor-pointer"></select>
          </div>

          <div class="hidden sm:flex sm:col-span-1 items-center justify-center text-slate-400 font-bold">→</div>

          <div class="sm:col-span-5 px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/70">
            <label for="modalReturnTime" class="block text-[11px] font-medium text-slate-500 mb-0.5">Return Time</label>
            <select id="modalReturnTime" class="w-full bg-transparent text-sm font-bold text-slate-900 focus:outline-none cursor-pointer"></select>
          </div>
        </div>
      </div>

      

      <!-- Modal Footer -->
      <div class="px-6 py-4 bg-slate-50 border-t border-slate-200 flex flex-wrap items-center justify-between gap-4">
        <div class="space-y-0.5">
          <div id="modalSummaryText" class="text-sm font-bold text-slate-900">13:00, 22/11 - 10:00, 23/11</div>
          <span id="rentalDurationBadge" class="inline-block text-[11px] font-mono font-semibold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800"><?= htmlspecialchars($schedule['durationLabel'] ?? '3 Hours Rental (3h)') ?></span>
        </div>
        <div class="flex flex-wrap items-center gap-2.5">
          <button type="button" id="btnApplyRentalTime" class="px-4 py-3 rounded-xl border border-slate-300 bg-white hover:bg-slate-100 text-slate-700 text-xs sm:text-sm font-bold transition cursor-pointer">
            Apply Only
          </button>
          <button type="button" id="btnApplyAndSearch" class="px-6 py-3 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white text-xs sm:text-sm font-bold transition cursor-pointer shadow-sm">
            Apply &amp; Search Cars →
          </button>
        </div>
      </div>

    </div>
  </div>

  <?php include __DIR__ . '/partials/offer-modal.html.php'; ?>

  <script>
    window.ECAR_UK_NOW_STR = '<?= date('Y-m-d\TH:i:s') ?>';
  </script>
  <script src="assets/JS/hero-ev.js"></script>
</body>
</html>
