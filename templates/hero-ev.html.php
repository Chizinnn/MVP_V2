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

  <!-- ========================================================
       AUREN LUXURY EXECUTIVE HEADER (FIGMA IMPORT)
       Translucent Obsidian glass with Diamond Brandmark & Dual Service
       ======================================================== -->
  <header class="auren-header-glass text-white sticky top-0 z-40 shadow-2xl transition-all">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-8 h-20 flex items-center justify-between gap-4">
      
      <!-- Brand Logo: Diamond mark + ECAR -->
      <div class="flex items-center gap-3 shrink-0">
        <a href="hero-ev.php" class="flex items-center gap-3 group text-white">
          <div class="brand-mark border-white/80 group-hover:border-emerald-400 transition-colors">
            <span class="font-bold">E</span>
          </div>
          <span class="text-xs sm:text-sm font-black tracking-[0.28em] text-white">ECAR</span>
        </a>
      </div>

      <!-- Navigation links matching Figma -->
      <nav class="hidden md:flex items-center gap-8 text-xs font-semibold tracking-wider text-slate-300">
        <a 
          href="hero-ev.php" 
          id="navTabSelfDrive"
          class="text-white border-b-2 border-emerald-500 pb-1 font-bold"
        >
          Car Rental
        </a>
        <a 
          href="chauffeur.php" 
          id="navTabChauffeur"
          class="hover:text-white transition-colors"
        >
          Chauffeur Drive
        </a>
        <a href="search-cars.php" class="hover:text-white transition-colors">
          Our Vehicles
        </a>
        <a href="activities.php" class="hover:text-white transition-colors">
          Activities & Bookings
        </a>
        <a href="hero-ev.php#reviewsSection" class="hover:text-white transition-colors">
          Why ECAR
        </a>
      </nav>

      <!-- Right Actions: Special Offers, Search & Sign In -->
      <div class="flex items-center gap-3 shrink-0">
        <!-- Special Offers: 15% discount -->
        <a 
          href="hero-ev.php#special-offer"
          id="btnSpecialOffersPromo"
          class="hidden sm:flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-950/80 border border-emerald-500/40 text-emerald-300 font-mono text-[11px] font-bold hover:bg-emerald-900 transition-all cursor-pointer"
          title="Click to view 15% Online Discount Offer"
        >
          <span>Offer</span>
          <span class="text-white">-15%</span>
        </a>

        <!-- Sign In / User Account -->
        <?php if (!empty($_SESSION['user'])): ?>
          <div class="flex items-center gap-2 shrink-0">
            <span class="hidden sm:inline text-xs font-semibold text-emerald-300">
              <?= htmlspecialchars($_SESSION['user']['full_name']) ?>
            </span>
            <a 
              href="login.php?action=logout&redirect=hero-ev.php" 
              id="btnNavAuth" 
              class="px-4 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-white font-bold text-xs tracking-wider transition-all border border-white/20 shrink-0 cursor-pointer"
            >
              Sign Out
            </a>
          </div>
        <?php else: ?>
          <a 
            href="login.php?redirect=hero-ev.php"
            id="btnNavAuth" 
            class="px-4 py-1.5 rounded-full bg-white hover:bg-slate-100 text-slate-900 font-bold text-xs tracking-wider transition-all shadow-md shrink-0 cursor-pointer"
          >
            Sign In
          </a>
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

    <!-- Central Full-Width Reservation Card (Auren Console Card) with Floating Top-Center Pill -->
    <div class="relative z-20 w-full max-w-[1380px] mx-auto mt-6">
      
      <!-- SERVICE MODE SELECTOR (FLOATING CENTERED PILL STRADDLING TOP EDGE) -->
      <div class="absolute left-1/2 -translate-x-1/2 -top-6 z-30">
        <div class="inline-flex items-center gap-1 p-1.5 rounded-2xl bg-enterprise-black/95 backdrop-blur-md border border-white/15 shadow-2xl" role="tablist" aria-label="Booking service type">
          <button
            type="button"
            id="serviceBoxSelfDrive"
            data-service-trigger="self_drive"
            role="tab"
            aria-selected="<?= $isSelfDrive ? 'true' : 'false' ?>"
            class="px-5 sm:px-7 py-2.5 rounded-xl text-xs sm:text-sm font-extrabold tracking-wide transition-all cursor-pointer whitespace-nowrap <?= $isSelfDrive ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-300 hover:text-white' ?>"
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

      <!-- PANEL 1: "BOOK A JOURNEY" (SELF-DRIVE - DEFAULT) -->
      <div id="panelBookJourney" data-service-panel="self_drive" class="space-y-4 <?= $isSelfDrive ? '' : 'hidden' ?>">
        
        <!-- Main Form (Car Rental Standard: Method GET to booking.php) -->
        <form action="booking.php" method="GET" class="space-y-4">

          <!-- Row 2: Rental Dates & Times + Action Button -->
          <div class="grid grid-cols-1 md:grid-cols-12 gap-3 lg:gap-4 items-start">
            
            <!-- Col 1: Pick-up Schedule Date & Time (col-span-5) -->
            <div class="md:col-span-5 space-y-1.5">
              <div class="flex items-center justify-between h-5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                  Pick-up Date & Time <span class="text-red-600">*</span>
                </label>
                <span class="text-[11px] text-emerald-700 font-bold hover:underline cursor-pointer">
                  +30m ASAP
                </span>
              </div>
              <div class="grid grid-cols-5 gap-2">
                <input 
                  type="date" 
                  name="pickup_date"
                  value="<?= date('Y-m-d') ?>"
                  required
                  class="enterprise-field-input col-span-3 h-12 px-3 text-xs sm:text-sm font-semibold rounded-xl"
                >
                <input 
                  type="time" 
                  name="pickup_time"
                  value="13:00"
                  required 
                  class="enterprise-field-input col-span-2 h-12 px-2 text-xs sm:text-sm font-semibold rounded-xl text-center"
                >
              </div>
            </div>

            <!-- Col 2: Return Schedule Date & Time (col-span-5) -->
            <div class="md:col-span-5 space-y-1.5">
              <div class="flex items-center justify-between h-5">
                <label class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                  Return Date & Time <span class="text-red-600">*</span>
                </label>
                <span id="rentalDurationBadge" class="text-[11px] font-mono font-bold text-emerald-800 bg-emerald-100 px-2.5 py-0.5 rounded">
                  21 Hours Rental (21h)
                </span>
              </div>
              <div class="grid grid-cols-5 gap-2">
                <input 
                  type="date" 
                  name="return_date"
                  value="<?= date('Y-m-d', strtotime('+1 day')) ?>"
                  required
                  class="enterprise-field-input col-span-3 h-12 px-3 text-xs sm:text-sm font-semibold rounded-xl"
                >
                <input 
                  type="time" 
                  name="return_time"
                  value="10:00"
                  required 
                  class="enterprise-field-input col-span-2 h-12 px-2 text-xs sm:text-sm font-semibold rounded-xl text-center"
                >
              </div>
            </div>

            <!-- Col 3: Direct Action CTA Button (col-span-2) -->
            <div class="md:col-span-2 space-y-1.5">
              <div class="h-5 flex items-center">
                <span class="block text-xs font-bold uppercase tracking-wider text-transparent select-none">Action</span>
              </div>
              <button 
                id="btnGetQuote"
                type="submit" 
                class="w-full h-12 px-3 auren-cta-btn font-extrabold text-xs sm:text-sm uppercase tracking-wider rounded-xl transition-all shadow-md hover:shadow-lg flex items-center justify-center gap-1.5 cursor-pointer"
              >
                <span>Search Cars →</span>
              </button>
            </div>

          </div>

          <!-- Pure Self-Drive Car Rental Trust Strip Footer -->
          <div class="pt-3.5 border-t border-slate-200/70 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-600">
            <div class="flex flex-wrap items-center gap-5">
              <span class="flex items-center gap-1.5 font-medium">
                <span class="text-emerald-700 font-bold">✓</span>
                <span>Unlimited UK Mileage</span>
              </span>
              <span class="flex items-center gap-1.5 font-medium">
                <span class="text-emerald-700 font-bold">✓</span>
                <span>24/7 Roadside Assistance</span>
              </span>
              <span class="flex items-center gap-1.5 font-medium">
                <span class="text-emerald-700 font-bold">✓</span>
                <span>Free 24h Cancellation</span>
              </span>
              <span class="flex items-center gap-1.5 font-medium">
                <span class="text-emerald-700 font-bold">✓</span>
                <span>DVLA Certified Vehicles</span>
              </span>
            </div>
            <div class="font-bold text-emerald-800 font-sans text-xs">
              <span>Instant Vehicle Confirmation</span>
            </div>
          </div>
        </form>

      </div>

      <!-- PANEL 2: "CHAUFFEUR DRIVE" (TOGGLED VIA BOX 2 / HEADER NAV) -->
      <div id="panelChauffeurDrive" data-service-panel="chauffeur" class="space-y-4 <?= !$isSelfDrive ? '' : 'hidden' ?>">
        <div class="rounded-xl border border-dashed border-slate-300 bg-white/70 p-6 text-center text-sm text-slate-600">
          Chauffeur Drive form container (Airport, Hotel &amp; City, Daily Hire 8h) — ready for Flow 3 integration.
        </div>
      </div>

      </div>
    </div>

  </main>

  <!-- ========================================================
       FLOATING HOTLINE CALL BUTTON (BOTTOM RIGHT)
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

  <script src="assets/JS/hero-ev.js"></script>
</body>
</html>
