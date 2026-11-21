<?php
$activeTab = $_GET['tab'] ?? 'airport';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Executive Chauffeur Drive — ECAR London</title>
  
  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  
  <!-- Google Fonts: Manrope, Playfair Display, DM Mono, Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@300;400;500&family=Manrope:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

  <!-- AUREN Luxury Tokens -->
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
<body class="bg-slate-950 text-slate-100 antialiased font-sans min-h-screen flex flex-col justify-between">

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
          class="text-white border-b-2 border-emerald-500 pb-1 font-bold"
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

      <!-- Right Actions: Special Offers & Sign In -->
      <div class="flex items-center gap-3 shrink-0">
        <a 
          href="hero-ev.php#special-offer"
          id="btnSpecialOffersPromo"
          class="hidden sm:flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-950/80 border border-emerald-500/40 text-emerald-300 font-mono text-[11px] font-bold hover:bg-emerald-900 transition-all cursor-pointer"
          title="View 15% Online Discount Offer"
        >
          <span>Offer</span>
          <span class="text-white">-15%</span>
        </a>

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
       HERO CHAUFFEUR DRIVE MAIN STAGE
       ======================================================== -->
  <main class="flex-1 chauffeur-hero-backdrop relative flex flex-col justify-center py-12 sm:py-16 lg:py-20 px-4 sm:px-6 lg:px-8 min-h-[660px]">
    
    <div class="max-w-[1380px] w-full mx-auto space-y-6 z-20">
      
      <!-- Top Title -->
      <div class="flex flex-col items-center text-center justify-center gap-4">
        <div class="space-y-2">
          <h1 class="text-4xl sm:text-6xl lg:text-7xl font-serif text-white tracking-tight leading-[0.98] drop-shadow-xl text-center mx-auto">
            Chauffeur Drive<br><span class="italic font-light text-slate-200">Executive Services.</span>
          </h1>
        </div>
      </div>

      <!-- Feedback / Confirmation if quote calculated -->
      <?php if (!empty($quote)): ?>
        <div class="bg-white rounded-2xl p-6 sm:p-8 text-slate-900 shadow-2xl border-2 border-emerald-500 max-w-2xl mx-auto space-y-4">
          <div class="flex items-center justify-between pb-3 border-b border-slate-200">
            <div>
              <span class="text-[11px] font-mono font-bold text-emerald-700 uppercase tracking-widest block">Guaranteed Chauffeur Quote</span>
              <h3 class="text-xl font-bold font-serif"><?= htmlspecialchars($quote['serviceTitle'] ?? 'Chauffeur Booking') ?></h3>
            </div>
            <div class="text-right">
              <span class="text-2xl font-black text-slate-900">£<?= number_format($quote['netFare'] ?? 0, 2) ?></span>
              <span class="text-xs text-slate-500 block">incl. 20% VAT</span>
            </div>
          </div>
          <div class="grid grid-cols-2 gap-4 text-xs">
            <div>
              <span class="text-slate-400 uppercase font-bold block text-[10px]">Pickup:</span>
              <span class="font-bold text-slate-800"><?= htmlspecialchars($quote['pickup'] ?? '') ?></span>
            </div>
            <div>
              <span class="text-slate-400 uppercase font-bold block text-[10px]">Drop-off:</span>
              <span class="font-bold text-slate-800"><?= htmlspecialchars($quote['dropoff'] ?? '') ?></span>
            </div>
            <div>
              <span class="text-slate-400 uppercase font-bold block text-[10px]">Vehicle & Capacity:</span>
              <span class="font-bold text-slate-800"><?= htmlspecialchars($quote['vehicleType'] ?? '') ?> · <?= htmlspecialchars($quote['pax'] ?? '1') ?> Pax</span>
            </div>
            <div>
              <span class="text-slate-400 uppercase font-bold block text-[10px]">Schedule:</span>
              <span class="font-bold text-slate-800"><?= htmlspecialchars($quote['schedule'] ?? 'Immediate') ?></span>
            </div>
          </div>
          <form action="chauffeur.php" method="POST" class="pt-3 border-t border-slate-200 flex items-center justify-end gap-3">
            <input type="hidden" name="action" value="confirm_booking">
            <input type="hidden" name="service_title" value="<?= htmlspecialchars($quote['serviceTitle'] ?? '') ?>">
            <input type="hidden" name="pickup" value="<?= htmlspecialchars($quote['pickup'] ?? '') ?>">
            <input type="hidden" name="dropoff" value="<?= htmlspecialchars($quote['dropoff'] ?? '') ?>">
            <input type="hidden" name="vehicle_type" value="<?= htmlspecialchars($quote['vehicleType'] ?? '') ?>">
            <input type="hidden" name="net_fare" value="<?= htmlspecialchars($quote['netFare'] ?? 0) ?>">
            <input type="hidden" name="schedule" value="<?= htmlspecialchars($quote['schedule'] ?? '') ?>">
            <a href="chauffeur.php?tab=<?= urlencode($activeTab) ?>" class="px-4 py-2 text-xs font-bold text-slate-600 hover:text-slate-900 rounded-lg">Modify</a>
            <button type="submit" class="px-6 py-2.5 bg-enterprise-green hover:bg-enterprise-greenDark text-white font-extrabold text-xs uppercase tracking-wider rounded-lg shadow-md transition">
              Confirm & Allocate Chauffeur →
            </button>
          </form>
        </div>
      <?php endif; ?>

      <!-- ====================================================
           CHAUFFEUR BOOKING CARD CONTAINER (AUREN CONSOLE)
           Tabs: Airport | Hotel & City | Daily Hire (8h)
           ==================================================== -->
      <div class="auren-console-card overflow-hidden shadow-2xl">
        
        <!-- TOP NAVIGATION TABS (HTML GET Anchor Links) -->
        <div class="flex flex-wrap bg-slate-900 text-white font-extrabold text-xs sm:text-sm border-b border-slate-800">
          <a 
            href="chauffeur.php?tab=airport" 
            class="flex-1 sm:flex-none sm:px-8 py-4 flex items-center justify-center transition <?= $activeTab === 'airport' ? 'bg-white text-slate-950 font-black border-b-2 border-emerald-600' : 'bg-slate-900 text-slate-300 hover:text-white hover:bg-slate-800' ?>"
          >
            Airport & Meet & Greet
          </a>
          <a 
            href="chauffeur.php?tab=hotel" 
            class="flex-1 sm:flex-none sm:px-8 py-4 flex items-center justify-center transition <?= $activeTab === 'hotel' ? 'bg-white text-slate-950 font-black border-b-2 border-emerald-600' : 'bg-slate-900 text-slate-300 hover:text-white hover:bg-slate-800' ?>"
          >
            Hotel & City
          </a>
          <a 
            href="chauffeur.php?tab=daily" 
            class="flex-1 sm:flex-none sm:px-8 py-4 flex items-center justify-center transition <?= $activeTab === 'daily' ? 'bg-white text-slate-950 font-black border-b-2 border-emerald-600' : 'bg-slate-900 text-slate-300 hover:text-white hover:bg-slate-800' ?>"
          >
            Daily Hire (8h)
          </a>
        </div>

        <!-- FORM CONTENT AREA -->
        <div class="p-5 sm:p-7">
          
          <?php if ($activeTab === 'airport'): ?>
            <!-- TAB PANE 1: AIRPORT & MEET & GREET -->
            <form action="chauffeur.php" method="POST" class="space-y-4">
              <input type="hidden" name="tab" value="airport">
              <input type="hidden" name="action" value="calculate_quote">

              <div class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4 items-end">
                <!-- Airport & Terminal -->
                <div class="md:col-span-6 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Arrival Airport & Terminal <span class="text-red-500">*</span>
                  </label>
                  <div class="grid grid-cols-12 gap-2">
                    <select 
                      name="airport" 
                      required 
                      class="col-span-7 px-3 py-3 text-xs sm:text-sm font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none transition"
                    >
                      <option value="" disabled selected>Select airport...</option>
                      <option value="Heathrow Airport (LHR)">Heathrow Airport (LHR)</option>
                      <option value="Gatwick Airport (LGW)">Gatwick Airport (LGW)</option>
                      <option value="City Airport (LCY)">City Airport (LCY)</option>
                      <option value="Stansted Airport (STN)">Stansted Airport (STN)</option>
                      <option value="Luton Airport (LTN)">Luton Airport (LTN)</option>
                    </select>

                    <select 
                      name="terminal" 
                      required 
                      class="col-span-5 px-3 py-3 text-xs sm:text-sm font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none transition"
                    >
                      <option value="" disabled selected>Terminal...</option>
                      <option value="Terminal 2">Terminal 2</option>
                      <option value="Terminal 3">Terminal 3</option>
                      <option value="Terminal 4">Terminal 4</option>
                      <option value="Terminal 5">Terminal 5</option>
                      <option value="North Terminal">North Terminal</option>
                      <option value="South Terminal">South Terminal</option>
                      <option value="Main Terminal">Main Terminal</option>
                    </select>
                  </div>
                </div>

                <!-- Destination Address -->
                <div class="md:col-span-6 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Drop-off Destination <span class="text-red-500">*</span>
                  </label>
                  <div>
                    <input 
                      type="text" 
                      name="dropoff" 
                      required 
                      placeholder="Hotel, postcode or London address..."
                      class="w-full px-3.5 py-3 text-xs sm:text-sm font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none transition"
                    >
                  </div>
                </div>
              </div>

              <!-- Row 2: Gate, Schedule, Pax, CTA -->
              <div class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4 items-end pt-1">
                <div class="md:col-span-3 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Gate / Flight Number <span class="text-red-500">*</span>
                  </label>
                  <input 
                    type="text" 
                    name="flight_no" 
                    required 
                    placeholder="e.g. BA-1492 / Gate 3" 
                    class="w-full px-3 py-3 text-xs sm:text-sm font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none uppercase"
                  >
                </div>

                <div class="md:col-span-4 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Pick-up Schedule <span class="text-red-600">*</span>
                  </label>
                  <div class="grid grid-cols-5 gap-1.5">
                    <input 
                      type="date" 
                      name="date" 
                      required 
                      value="<?= date('Y-m-d') ?>"
                      class="col-span-3 py-3 px-2 text-xs font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none"
                    >
                    <input 
                      type="time" 
                      name="time" 
                      required 
                      value="14:00"
                      class="col-span-2 py-3 px-1 text-xs font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none"
                    >
                  </div>
                </div>

                <div class="md:col-span-2 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Seats
                  </label>
                  <select 
                    name="pax" 
                    class="w-full px-2 py-3 text-xs sm:text-sm font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none"
                  >
                    <option value="1">1 Pax (Saloon)</option>
                    <option value="2" selected>2 Pax (Saloon)</option>
                    <option value="3">3 Pax (Saloon)</option>
                    <option value="4">4 Pax (Saloon)</option>
                    <option value="5">5 Pax (MPV 7-Seat)</option>
                    <option value="6">6 Pax (MPV 7-Seat)</option>
                    <option value="7">7 Pax (MPV 7-Seat)</option>
                  </select>
                </div>

                <div class="md:col-span-3">
                  <button 
                    type="submit" 
                    class="w-full py-3.5 bg-enterprise-green hover:bg-enterprise-greenDark text-white font-extrabold text-xs sm:text-sm uppercase tracking-wider rounded-xl shadow-md hover:shadow-lg transition flex items-center justify-center gap-1.5 cursor-pointer"
                  >
                    <span>Get Quote (-15%)</span>
                    <span>→</span>
                  </button>
                </div>
              </div>

              <!-- Row 3: Meet & Greet Option -->
              <div class="pt-3 border-t border-slate-100 flex flex-col md:flex-row md:items-center justify-between gap-3 text-xs bg-slate-50/70 p-3 rounded-xl border border-slate-200">
                <div class="flex items-center gap-3">
                  <label class="flex items-center gap-2 cursor-pointer font-bold text-slate-800">
                    <input 
                      type="checkbox" 
                      name="meet_greet" 
                      value="1"
                      checked 
                      class="w-4 h-4 text-emerald-600 rounded border-slate-300 focus:ring-emerald-500 accent-emerald-600"
                    >
                    <span>Meet & Greet in Arrivals (+£15.00)</span>
                  </label>
                </div>

                <div class="flex-1 max-w-sm flex items-center gap-2">
                  <label class="text-[11px] font-bold text-slate-600 shrink-0">Sign Name:</label>
                  <input 
                    type="text" 
                    name="board_name" 
                    placeholder="e.g. Mr. Johnathan Sterling" 
                    class="w-full px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white focus:border-emerald-600 focus:outline-none"
                  >
                </div>

                <div class="text-[11px] text-slate-500 font-medium">
                  60-min free wait time after flight touchdown.
                </div>
              </div>

            </form>

          <?php elseif ($activeTab === 'hotel'): ?>
            <!-- TAB PANE 2: HOTEL & CITY TRANSFER -->
            <form action="chauffeur.php" method="POST" class="space-y-4">
              <input type="hidden" name="tab" value="hotel">
              <input type="hidden" name="action" value="calculate_quote">

              <div class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4 items-end">
                <div class="md:col-span-4 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Hotel Name <span class="text-red-500">*</span>
                  </label>
                  <input 
                    type="text" 
                    name="hotel_name" 
                    required 
                    placeholder="The Savoy, The Ritz, Hilton..." 
                    class="w-full px-3.5 py-3 text-xs sm:text-sm font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none transition"
                  >
                </div>

                <div class="md:col-span-4 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Pick-up <span class="text-red-500">*</span>
                  </label>
                  <input 
                    type="text" 
                    name="pickup" 
                    required 
                    placeholder="Address or meeting point..." 
                    class="w-full px-3.5 py-3 text-xs sm:text-sm font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none transition"
                  >
                </div>

                <div class="md:col-span-4 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Drop-off <span class="text-red-500">*</span>
                  </label>
                  <input 
                    type="text" 
                    name="dropoff" 
                    required 
                    placeholder="Destination or airport..." 
                    class="w-full px-3.5 py-3 text-xs sm:text-sm font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none transition"
                  >
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4 items-end pt-2">
                <div class="md:col-span-5 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Schedule <span class="text-red-500">*</span>
                  </label>
                  <div class="grid grid-cols-5 gap-1.5">
                    <input 
                      type="date" 
                      name="date" 
                      required 
                      value="<?= date('Y-m-d') ?>"
                      class="col-span-3 py-3 px-2 text-xs font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none"
                    >
                    <input 
                      type="time" 
                      name="time" 
                      required 
                      value="10:00"
                      class="col-span-2 py-3 px-1 text-xs font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none"
                    >
                  </div>
                </div>

                <div class="md:col-span-3 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Passengers
                  </label>
                  <select 
                    name="pax" 
                    class="w-full px-3 py-3 text-xs sm:text-sm font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none"
                  >
                    <option value="1">1 Pax (Saloon)</option>
                    <option value="2" selected>2 Pax (Saloon)</option>
                    <option value="3">3 Pax (Saloon)</option>
                    <option value="4">4 Pax (Saloon)</option>
                    <option value="5">5 Pax (Luxury MPV)</option>
                    <option value="6">6 Pax (Luxury MPV)</option>
                    <option value="7">7 Pax (Luxury MPV)</option>
                  </select>
                </div>

                <div class="md:col-span-4">
                  <button 
                    type="submit" 
                    class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs sm:text-sm rounded-xl shadow-lg transition flex items-center justify-center cursor-pointer"
                  >
                    <span>Get Quote (-15%)</span>
                  </button>
                </div>
              </div>

            </form>

          <?php else: ?>
            <!-- TAB PANE 3: DAILY HIRE (8H BLOCK) -->
            <form action="chauffeur.php" method="POST" class="space-y-4">
              <input type="hidden" name="tab" value="daily">
              <input type="hidden" name="action" value="calculate_quote">

              <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl flex items-center gap-3 text-xs text-emerald-900">
                <div>
                  <strong>Fixed 8-hour chauffeur block.</strong>
                  <p class="text-[11px] text-emerald-700 mt-0.5">As-directed executive service. Extra hours billed at £35/hr.</p>
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4 items-end">
                <div class="md:col-span-6 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Pick-up Location <span class="text-red-500">*</span>
                  </label>
                  <input 
                    type="text" 
                    name="pickup" 
                    required 
                    placeholder="Address, hotel or headquarters..." 
                    class="w-full px-3.5 py-3 text-xs sm:text-sm font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none transition"
                  >
                </div>

                <div class="md:col-span-6 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Drop-off (Optional)
                  </label>
                  <input 
                    type="text" 
                    name="dropoff" 
                    placeholder="Optional — As directed by passenger" 
                    class="w-full px-3.5 py-3 text-xs sm:text-sm font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none transition"
                  >
                </div>
              </div>

              <div class="grid grid-cols-1 md:grid-cols-12 gap-3 sm:gap-4 items-end pt-2">
                <div class="md:col-span-3 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Vehicle Class
                  </label>
                  <select 
                    name="vehicle_class" 
                    class="w-full px-3 py-3 text-xs sm:text-sm font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none"
                  >
                    <option value="Executive Saloon (1-4 Pax)">Executive Saloon (1-4 Pax)</option>
                    <option value="Luxury MPV (5-7 Pax)">Luxury MPV (5-7 Pax)</option>
                  </select>
                </div>

                <div class="md:col-span-4 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Schedule <span class="text-red-500">*</span>
                  </label>
                  <div class="grid grid-cols-5 gap-1.5">
                    <input 
                      type="date" 
                      name="date" 
                      required 
                      value="<?= date('Y-m-d') ?>"
                      class="col-span-3 py-3 px-2 text-xs font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none"
                    >
                    <input 
                      type="time" 
                      name="time" 
                      required 
                      value="09:00"
                      class="col-span-2 py-3 px-1 text-xs font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none"
                    >
                  </div>
                </div>

                <div class="md:col-span-2 space-y-1">
                  <label class="block text-[11px] font-extrabold uppercase tracking-wider text-slate-700">
                    Passengers
                  </label>
                  <select 
                    name="pax" 
                    class="w-full px-2 py-3 text-xs sm:text-sm font-bold text-slate-900 border border-slate-300 rounded-xl bg-slate-50 focus:bg-white focus:border-emerald-600 focus:outline-none"
                  >
                    <option value="1">1 Pax</option>
                    <option value="2" selected>2 Pax</option>
                    <option value="3">3 Pax</option>
                    <option value="4">4 Pax</option>
                    <option value="5">5 Pax</option>
                    <option value="6">6 Pax</option>
                    <option value="7">7 Pax</option>
                  </select>
                </div>

                <div class="md:col-span-3">
                  <button 
                    type="submit" 
                    class="w-full py-3.5 bg-emerald-600 hover:bg-emerald-700 text-white font-black text-xs sm:text-sm rounded-xl shadow-lg transition flex items-center justify-center cursor-pointer"
                  >
                    <span>Book 8h Block (-15%)</span>
                  </button>
                </div>
              </div>

            </form>
          <?php endif; ?>

        </div>

        <!-- BOTTOM BRAND COMMITMENT FOOTER -->
        <div class="bg-slate-50 px-5 py-3 border-t border-slate-200 flex flex-wrap items-center justify-between text-[11px] text-slate-500 gap-2">
          <span><strong>ECar Executive Vehicles</strong></span>
          <div class="flex items-center gap-4">
            <span>✓ Fixed Tariff</span>
            <span>✓ TfL Licensed</span>
            <span>✓ Onboard Wi-Fi & Water</span>
          </div>
        </div>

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

  <!-- FLOATING HOTLINE -->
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
