<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Fleet Directory — ECAR London Executive Fleet</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/ecar-favicon.svg">
  
  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  
  <!-- Google Fonts: Manrope, Playfair Display, DM Mono, Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@300;400;500&family=Manrope:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

  <!-- Enterprise / AUREN Luxury Design Tokens -->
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
              champagne: '#C9B995'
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
<body class="bg-slate-100 text-slate-900 antialiased font-sans min-h-screen flex flex-col justify-between">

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
          class="hover:text-white transition-colors"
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
        <a href="search-cars.php" class="text-white border-b-2 border-emerald-500 pb-1 font-bold">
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
          title="View 15% Online Discount Offer"
        >
          <span>Offer</span>
          <span class="text-white">-15%</span>
        </a>

        <!-- Sign In Button -->
        <a 
          href="hero-ev.php#signin"
          id="btnNavAuth" 
          class="px-4 py-1.5 rounded-full bg-white hover:bg-slate-100 text-slate-900 font-bold text-xs tracking-wider transition-all shadow-md shrink-0 cursor-pointer"
        >
          Sign In
        </a>
      </div>

    </div>
  </header>

  <!-- ========================================================
       TOP SEARCH & FILTER HERO STRIP (CLEAN & HIGH-CONTRAST)
       ======================================================== -->
  <section class="bg-white border-b border-slate-200 py-8 sm:py-10 px-4 sm:px-6 shadow-xs">
    <div class="max-w-[1400px] mx-auto space-y-6">
      
      <!-- Top Navigation Breadcrumb & Back Button -->
      <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-slate-100">
        <a 
          href="hero-ev.php" 
          class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 hover:text-slate-900 border border-slate-200 font-bold text-xs transition-all shadow-xs group cursor-pointer"
        >
          <span class="text-emerald-700 group-hover:-translate-x-0.5 transition-transform font-bold">←</span>
          <span>Return to Booking Portal</span>
        </a>

        <div class="flex items-center gap-3">
          <span id="fleetResultCounter" class="text-xs font-mono font-bold text-emerald-800 bg-emerald-50 px-3.5 py-1.5 rounded-full border border-emerald-300 flex items-center gap-2 shadow-xs">
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
            <span>Showing <?= count($cars ?? []) ?> available vehicles</span>
          </span>
        </div>
      </div>

      <!-- Main Heading & Value Pitch -->
      <div class="space-y-2">
        <h1 class="text-2xl sm:text-4xl font-black text-slate-900 tracking-tight">
          Explore & Search Private-Hire Fleet
        </h1>
      </div>

      <!-- Prominent Search Form (Server-side GET) -->
      <form action="search-cars.php" method="GET" class="relative max-w-4xl">
        <?php if (!empty($activeCategory) && $activeCategory !== 'all'): ?>
          <input type="hidden" name="category" value="<?= htmlspecialchars($activeCategory) ?>">
        <?php endif; ?>
        <input 
          type="text" 
          name="q" 
          value="<?= htmlspecialchars($searchQuery ?? '') ?>"
          placeholder="Type car name, brand, seats (e.g. Tesla, Mercedes, MPV, 7-seater, BMW, Estate, Camry, Audi)..."
          autocomplete="off"
          class="w-full pl-12 pr-28 py-3.5 sm:py-4 rounded-2xl border-2 border-slate-300 focus:border-enterprise-green focus:ring-4 focus:ring-emerald-500/15 text-slate-900 text-sm sm:text-base font-semibold placeholder:text-slate-400 bg-white shadow-sm outline-none transition-all"
        >
        <span class="absolute left-4 top-3.5 sm:top-4 text-xl text-slate-400">🚗</span>
        <button 
          type="submit" 
          class="absolute right-3 top-2.5 sm:top-3 px-4 py-2 bg-enterprise-green hover:bg-enterprise-greenDark text-white text-xs font-bold rounded-xl transition"
        >
          Search
        </button>
      </form>

      <!-- Quick Filter Pills (Category Tabs) -->
      <?php $currCat = $activeCategory ?? 'all'; ?>
      <div class="flex flex-wrap items-center gap-2 pt-1">
        <a 
          href="search-cars.php?category=all<?= !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '' ?>" 
          class="category-filter-btn px-4 py-2 rounded-full text-xs font-bold transition-all <?= $currCat === 'all' ? 'border-2 border-enterprise-green bg-emerald-50 text-enterprise-greenDark' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300' ?>"
        >
          All Vehicles
        </a>
        <a 
          href="search-cars.php?category=saloon<?= !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '' ?>" 
          class="category-filter-btn px-4 py-2 rounded-full text-xs font-bold transition-all <?= $currCat === 'saloon' ? 'border-2 border-enterprise-green bg-emerald-50 text-enterprise-greenDark' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300' ?>"
        >
          Saloon / Sedan
        </a>
        <a 
          href="search-cars.php?category=estate<?= !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '' ?>" 
          class="category-filter-btn px-4 py-2 rounded-full text-xs font-bold transition-all <?= $currCat === 'estate' ? 'border-2 border-enterprise-green bg-emerald-50 text-enterprise-greenDark' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300' ?>"
        >
          Executive Estate
        </a>
        <a 
          href="search-cars.php?category=mpv<?= !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '' ?>" 
          class="category-filter-btn px-4 py-2 rounded-full text-xs font-bold transition-all <?= $currCat === 'mpv' ? 'border-2 border-enterprise-green bg-emerald-50 text-enterprise-greenDark' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300' ?>"
        >
          MPV 7-8 Seater
        </a>
        <a 
          href="search-cars.php?category=ev<?= !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '' ?>" 
          class="category-filter-btn px-4 py-2 rounded-full text-xs font-bold transition-all <?= $currCat === 'ev' ? 'border-2 border-enterprise-green bg-emerald-50 text-enterprise-greenDark' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300' ?>"
        >
          100% Electric EV
        </a>
        <a 
          href="search-cars.php?category=vip<?= !empty($searchQuery) ? '&q=' . urlencode($searchQuery) : '' ?>" 
          class="category-filter-btn px-4 py-2 rounded-full text-xs font-bold transition-all <?= $currCat === 'vip' ? 'border-2 border-enterprise-green bg-emerald-50 text-enterprise-greenDark' : 'border border-slate-200 bg-white text-slate-600 hover:border-slate-300' ?>"
        >
          First Class VIP
        </a>
      </div>

    </div>
  </section>

  <!-- ========================================================
       LIST CÁC XE Ở PHÍA DƯỚI (FLEET VEHICLES LISTING)
       ======================================================== -->
  <main class="flex-1 bg-slate-100 py-10 px-4 sm:px-6">
    <div class="max-w-[1400px] mx-auto space-y-6">
      
      <!-- List Grid Container -->
      <div id="fleetCarListContainer" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        <?php if (empty($cars)): ?>
          <div class="col-span-full bg-white rounded-2xl border border-slate-200 p-12 text-center space-y-4">
            <div class="w-16 h-16 rounded-full bg-slate-100 text-3xl flex items-center justify-center mx-auto">🔍</div>
            <div>
              <h3 class="text-base font-extrabold text-slate-900">No vehicles match your search</h3>
              <p class="text-xs text-slate-500 mt-1">Try searching for keywords like "Tesla", "Mercedes", "7-Seater", "MPV", "Estate", or "Hybrid".</p>
            </div>
            <a href="search-cars.php" class="inline-block px-5 py-2.5 bg-enterprise-green hover:bg-enterprise-greenDark text-white font-extrabold text-xs uppercase tracking-wider rounded-lg shadow-sm">
              Reset Filter & View All Vehicles
            </a>
          </div>
        <?php else: ?>
          <?php foreach ($cars as $car): ?>
            <div class="car-interactive-card group">
              <!-- Top Car Image Container -->
              <div class="car-image-container">
                <img 
                  src="<?= htmlspecialchars($car['image'] ?? '') ?>" 
                  alt="<?= htmlspecialchars($car['name'] ?? '') ?>" 
                  loading="lazy"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-black/40 via-transparent to-transparent opacity-0 group-hover:opacity-100 transition-opacity duration-300"></div>
                
                <!-- Feature Badge -->
                <div class="absolute top-3 left-3 car-card-badge">
                  <span class="text-[10px] font-mono font-bold bg-white/95 text-slate-900 px-2.5 py-1 rounded shadow-sm uppercase">
                    <?= htmlspecialchars($car['classBadge'] ?? 'Standard') ?>
                  </span>
                </div>
              </div>

              <!-- Info Drawer at bottom -->
              <div class="car-card-drawer space-y-3">
                
                <!-- Always visible: Car Name & Price -->
                <div class="flex items-start justify-between gap-2">
                  <div>
                    <h3 class="text-base font-black text-slate-900 group-hover:text-enterprise-green transition-colors leading-tight">
                      <?= htmlspecialchars($car['name'] ?? '') ?>
                    </h3>
                    <div class="flex items-center gap-1.5 mt-1">
                      <span class="text-xs text-slate-400 line-through">£<?= number_format($car['grossPrice'] ?? 0, 2) ?></span>
                      <span class="text-base font-black text-slate-900">£<?= number_format($car['netPrice'] ?? 0, 2) ?></span>
                      <span class="text-[10px] text-slate-500 font-normal">+ VAT</span>
                    </div>
                  </div>
                  <span class="text-[10px] font-bold text-emerald-800 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200 shrink-0">
                    -15% Web
                  </span>
                </div>

                <!-- Details -->
                <div class="car-card-hidden-details space-y-2.5 pt-2 border-t border-slate-100">
                  <div class="flex items-center gap-3 text-xs font-bold text-slate-700 bg-slate-50 p-2 rounded-lg border border-slate-100">
                    <span class="flex items-center gap-1.5">👤 <?= (int)($car['seats'] ?? 4) ?> Passengers</span>
                    <span class="text-slate-300">•</span>
                    <span class="flex items-center gap-1.5">🧳 <?= (int)($car['bags'] ?? 2) ?> Suitcases</span>
                  </div>

                  <p class="text-xs text-slate-500 leading-relaxed line-clamp-2">
                    <?= htmlspecialchars($car['desc'] ?? '') ?>
                  </p>

                  <a 
                    href="booking.php?step=1&veh=<?= urlencode($car['category'] === 'mpv' ? 'mpv' : ($car['category'] === 'ev' ? 'ev' : ($car['category'] === 'estate' ? 'estate' : 'saloon'))) ?>" 
                    class="w-full py-2 bg-enterprise-green hover:bg-enterprise-greenDark text-white font-extrabold rounded-lg text-xs uppercase tracking-wider transition-all shadow-sm flex items-center justify-center gap-2"
                  >
                    <span>Book This Vehicle (-15%)</span>
                    <span>→</span>
                  </a>
                </div>

              </div>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

    </div>
  </main>

  <!-- ========================================================
       FOOTER LEGAL STRIP
       ======================================================== -->
  <footer class="bg-enterprise-black text-slate-400 text-[11px] py-4 px-4 sm:px-6 border-t border-white/10">
    <div class="max-w-[1400px] mx-auto flex flex-wrap items-center justify-between gap-3">
      <div class="flex items-center gap-4">
        <span>© 2026 PrivateHire Cars Ltd (ECar Platform). Est. 2012.</span>
        <span class="text-white/20">|</span>
        <span>Licensed Private Hire Operator (TfL PHV)</span>
      </div>
      <div class="flex items-center gap-4 text-slate-400">
        <a href="hero-ev.php#policy" class="hover:underline">24h Cancellation Policy</a>
        <a href="hero-ev.php#vat" class="hover:underline">VAT Reg #GB 982 1204 88</a>
        <a href="hero-ev.php#terms" class="hover:underline">Terms & Conditions</a>
      </div>
    </div>
  </footer>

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

</body>
</html>
