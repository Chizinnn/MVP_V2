<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Why ECAR — ECar Platform London</title>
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
  <style>
    .why-hero-london-bg {
      background-image:
        linear-gradient(to bottom, rgba(11, 18, 16, 0.88) 0%, rgba(11, 18, 16, 0.68) 50%, rgba(11, 18, 16, 0.94) 100%),
        url('https://images.unsplash.com/photo-1513635269975-59663e0ac1ad?q=80&w=2000&auto=format&fit=crop');
      background-size: cover;
      background-position: center 45%;
    }
    .why-card-enterprise {
      background: #FFFFFF;
      border: 1px solid #D8DCE1;
      border-radius: 16px;
      overflow: hidden;
      box-shadow: 0 10px 30px -12px rgba(17, 22, 27, 0.08);
    }
  </style>
</head>
<body class="bg-slate-100 text-enterprise-slate antialiased font-sans enterprise-hero-viewport">
<?php
  $isStaffHeader = !empty($_SESSION['staff']) && ($_SESSION['staff']['role'] ?? '') === 'staff';
  $staffHeader = $_SESSION['staff'] ?? null;
  $actingCustHeader = $_SESSION['acting_customer'] ?? null;
?>

  <!-- ========================================================
       AUREN LUXURY EXECUTIVE HEADER
       ======================================================== -->
  <header class="auren-header-glass text-white sticky top-0 z-40 shadow-2xl transition-all">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-8 h-20 flex items-center justify-between gap-4">

      <!-- Brand Logo -->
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

      <!-- Right Actions: Why ECAR (active), Special Offers, Register & Sign In (or Staff Desk) -->
      <div class="flex items-center gap-3 shrink-0">
        <?php if (!$isStaffHeader): ?>
          <a href="why-ecar.php" class="hidden md:inline-flex flex-col items-center text-xs font-bold tracking-wider text-white pr-2">
            <span>Why ECAR</span>
            <span class="mt-1 w-6 h-0.5 rounded-full bg-emerald-400"></span>
          </a>

          <span class="hidden md:inline-block h-4 w-px bg-white/25 mr-1" aria-hidden="true"></span>

          <a
            href="hero-ev.php"
            class="hidden sm:flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-950/80 border border-emerald-500/40 text-emerald-300 font-mono text-[11px] font-bold hover:bg-emerald-900 transition-all"
            title="15% Online Discount Offer"
          >
            <span>Offer</span>
            <span class="text-white">-15%</span>
          </a>
        <?php endif; ?>

        <?php if ($isStaffHeader): ?>
          <div class="flex items-center gap-2 shrink-0">
            <a
              href="admin.php"
              class="px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold text-xs tracking-wider transition-all border border-white/25 shrink-0"
            >
              Back Office
            </a>
            <a
              href="call-centre.php"
              class="px-3.5 py-1.5 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs tracking-wider transition-all shadow-md shrink-0"
            >
              <?= !empty($actingCustHeader) ? 'Switch Customer' : 'Call Centre Desk →' ?>
            </a>
            <a
              href="login.php?action=logout&amp;redirect=why-ecar.php"
              class="px-3.5 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold text-xs tracking-wider transition-all border border-white/25 shrink-0"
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

            <div
              id="userMenuDropdown"
              class="hidden absolute right-0 top-full mt-2 w-72 bg-white text-slate-900 rounded-2xl border border-slate-200 shadow-2xl overflow-hidden z-50"
            >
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
              </div>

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
                  href="login.php?action=logout&amp;redirect=why-ecar.php"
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
              href="login.php?mode=register&amp;redirect=why-ecar.php"
              class="px-4 py-1.5 rounded-full bg-white/10 hover:bg-white/20 text-white font-bold text-xs tracking-wider transition-all border border-white/25 shrink-0"
            >
              Register
            </a>
            <a
              href="login.php?redirect=why-ecar.php"
              class="px-4 py-1.5 rounded-full bg-enterprise-green hover:bg-enterprise-greenDark text-white font-bold text-xs tracking-wider transition-all shadow-md shrink-0"
            >
              Sign In
            </a>
          </div>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <!-- ========================================================
       1. EDITORIAL HERO SECTION (CENTERED OVER LONDON BACKDROP)
       ======================================================== -->
  <section class="why-hero-london-bg text-white pt-20 sm:pt-24 pb-16 border-b border-white/10">
    <div class="max-w-[1280px] mx-auto px-4 sm:px-8 text-center">
      <h1 class="font-serif text-4xl sm:text-6xl leading-[1.06] font-semibold tracking-tight text-white max-w-[720px] mx-auto">
        London private hire<br>
        <span class="text-luxury-champagne">Built on certainty</span>
      </h1>
      <p class="mt-6 text-base sm:text-[17px] leading-[1.6] text-slate-200 max-w-[560px] mx-auto">
        Self-Drive rentals and TfL-licensed Chauffeur journeys in one seamless platform across Greater London.
      </p>
      <div class="mt-9 flex flex-wrap items-center justify-center gap-4">
        <a
          href="search-cars.php"
          class="px-7 py-3.5 rounded-xl bg-enterprise-green hover:bg-enterprise-greenDark text-white font-bold text-sm tracking-wide shadow-lg transition"
        >
          Explore Our Fleet →
        </a>
        <a
          href="#compare-services"
          class="px-7 py-3.5 rounded-xl bg-white/15 hover:bg-white/25 border border-white/25 text-white font-semibold text-sm tracking-wide transition"
        >
          Compare Services
        </a>
      </div>

      <!-- Trust Metrics Strip -->
      <div class="mt-16 pt-8 border-t border-white/15 grid grid-cols-2 lg:grid-cols-4 gap-6 text-left">
        <div>
          <p class="font-mono text-2xl sm:text-3xl font-medium text-white">99.4%</p>
          <p class="mt-1 text-xs text-slate-300">On-time London dispatch</p>
        </div>
        <div>
          <p class="font-mono text-2xl sm:text-3xl font-medium text-luxury-champagne">100%</p>
          <p class="mt-1 text-xs text-slate-300">TfL PHV &amp; DVLA verified</p>
        </div>
        <div>
          <p class="font-mono text-2xl sm:text-3xl font-medium text-white">£0</p>
          <p class="mt-1 text-xs text-slate-300">Hidden fees or surge rates</p>
        </div>
        <div>
          <p class="font-mono text-2xl sm:text-3xl font-medium text-emerald-400">4.9 / 5</p>
          <p class="mt-1 text-xs text-slate-300">3,420+ completed journeys</p>
        </div>
      </div>
    </div>
  </section>

  <!-- ========================================================
       2. VISUAL PILLARS (IMAGE + CONCISE CAPTION CARDS)
       ======================================================== -->
  <section class="bg-luxury-paper py-16 border-b border-enterprise-border">
    <div class="max-w-[1280px] mx-auto px-4 sm:px-8">
      <div class="mb-10">
        <h2 class="text-2xl sm:text-3xl font-extrabold text-enterprise-black tracking-tight">Why travellers choose ECar</h2>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Card 1 -->
        <div class="lg:col-span-7 why-card-enterprise grid grid-cols-1 sm:grid-cols-12">
          <div class="sm:col-span-5">
            <img
              src="https://images.unsplash.com/photo-1542362567-b07e54358753?q=80&w=1000&auto=format&fit=crop"
              alt="Audi A6 Avant"
              class="w-full h-52 sm:h-full sm:min-h-[220px] object-cover"
            />
          </div>
          <div class="sm:col-span-7 p-7 flex flex-col justify-between">
            <div>
              <h3 class="text-xl font-bold text-enterprise-black">Self-Drive or Chauffeur</h3>
              <p class="mt-2.5 text-sm text-enterprise-grayText leading-relaxed">
                Switch effortlessly between independent UK driving and executive TfL chauffeur transfers on one account.
              </p>
            </div>
            <div class="mt-4 pt-3 border-t border-slate-100 font-mono text-xs text-enterprise-slate">
              Saloon • Estate • EV • 8-Seater MPV
            </div>
          </div>
        </div>

        <!-- Card 2 -->
        <div class="lg:col-span-5 rounded-2xl bg-enterprise-black text-white overflow-hidden shadow-lg flex flex-col">
          <div class="h-40">
            <img
              src="https://images.unsplash.com/photo-1503376780353-7e6692767b70?q=80&w=1000&auto=format&fit=crop"
              alt="Executive Luxury Car"
              class="w-full h-full object-cover"
            />
          </div>
          <div class="p-6">
            <h3 class="text-lg font-bold text-white">10-minute reservation hold</h3>
            <p class="mt-1.5 text-sm text-slate-300">
              Your selected vehicle is locked exclusively at checkout so you never lose availability.
            </p>
          </div>
        </div>

        <!-- Card 3 -->
        <div class="lg:col-span-6 why-card-enterprise grid grid-cols-1 sm:grid-cols-12">
          <div class="sm:col-span-5">
            <img
              src="https://images.unsplash.com/photo-1560958089-b8a1929cea89?q=80&w=1000&auto=format&fit=crop"
              alt="Tesla Electric Vehicle"
              class="w-full h-48 sm:h-full sm:min-h-[200px] object-cover"
            />
          </div>
          <div class="sm:col-span-7 p-7 flex flex-col justify-center">
            <h3 class="text-lg font-bold text-enterprise-black">Age &amp; DVLA checks built in</h3>
            <p class="mt-2 text-sm text-enterprise-grayText leading-relaxed">
              Self-Drive enforces 17+ age verification automatically. Under-17 guests are guided to licensed Chauffeur Drive.
            </p>
          </div>
        </div>

        <!-- Card 4 -->
        <div class="lg:col-span-6 why-card-enterprise grid grid-cols-1 sm:grid-cols-12">
          <div class="sm:col-span-5 relative">
            <img
              src="https://images.unsplash.com/photo-1519641471654-76ce0107ad1b?q=80&w=1000&auto=format&fit=crop"
              alt="Group MPV"
              class="w-full h-48 sm:h-full sm:min-h-[200px] object-cover"
            />
            <div class="absolute bottom-3 left-3 px-3 py-1.5 rounded-lg bg-enterprise-green text-white font-mono text-sm font-bold shadow-md">
              -15% Online
            </div>
          </div>
          <div class="sm:col-span-7 p-7 flex flex-col justify-center">
            <h3 class="text-lg font-bold text-enterprise-black">Upfront fares &amp; instant PDF receipt</h3>
            <p class="mt-2 text-sm text-enterprise-grayText leading-relaxed">
              No hidden surcharges. Online members automatically save 15% with VAT-ready PDF receipts on confirmation.
            </p>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ========================================================
       3. SERVICE COMPARISON WITH VEHICLE PHOTOS
       ======================================================== -->
  <section id="compare-services" class="bg-slate-100 py-16 border-b border-enterprise-border">
    <div class="max-w-[1280px] mx-auto px-4 sm:px-8">
      <div class="text-center max-w-[600px] mx-auto mb-10">
        <h2 class="text-2xl sm:text-3xl font-extrabold text-enterprise-black tracking-tight">Compare our two services</h2>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 items-stretch">
        <!-- Self-Drive Card -->
        <div class="why-card-enterprise flex flex-col justify-between">
          <div>
            <div class="h-52 relative">
              <img
                src="https://images.unsplash.com/photo-1617814076367-b759c7d7e738?q=80&w=1200&auto=format&fit=crop"
                alt="Self-Drive Saloon"
                class="w-full h-full object-cover"
              />
              <div class="absolute inset-0 bg-gradient-to-t from-black/70 via-black/15 to-transparent"></div>
              <div class="absolute bottom-4 left-6 right-6 flex items-end justify-between text-white">
                <div>
                  <span class="font-mono text-[11px] uppercase tracking-wider text-emerald-300 font-bold">Hire without Driver</span>
                  <h3 class="text-2xl font-extrabold">Self-Drive Rental</h3>
                </div>
                <span class="font-mono text-sm font-bold bg-white/15 backdrop-blur px-3 py-1 rounded-full border border-white/25">From £41 / day</span>
              </div>
            </div>
            <div class="p-7 space-y-3 text-sm">
              <div class="flex justify-between py-1.5 border-b border-slate-100 gap-4">
                <span class="text-enterprise-grayText">Minimum Age</span>
                <span class="font-semibold text-enterprise-black text-right">17+ years old (valid licence)</span>
              </div>
              <div class="flex justify-between py-1.5 border-b border-slate-100 gap-4">
                <span class="text-enterprise-grayText">Mileage &amp; Recovery</span>
                <span class="font-semibold text-enterprise-black text-right">Unlimited UK + 24/7 Roadside</span>
              </div>
              <div class="flex justify-between py-1.5 gap-4">
                <span class="text-enterprise-grayText">Emissions Zone</span>
                <span class="font-semibold text-enterprise-black text-right">100% ULEZ Exempt Fleet</span>
              </div>
            </div>
          </div>
          <div class="px-7 pb-7">
            <?php if (!empty($isUnder17)): ?>
              <div class="w-full py-3.5 px-4 rounded-xl bg-slate-200 text-slate-600 text-center font-bold text-xs sm:text-sm">
                Unavailable for Under-17 Accounts (Use Chauffeur Drive)
              </div>
            <?php else: ?>
              <a
                href="search-cars.php?service=self_drive"
                class="block w-full py-3.5 rounded-xl bg-enterprise-black hover:bg-slate-800 text-white text-center font-bold text-sm transition"
              >
                Browse Self-Drive Cars
              </a>
            <?php endif; ?>
          </div>
        </div>

        <!-- Chauffeur Card -->
        <div class="rounded-2xl bg-white border-2 border-enterprise-green overflow-hidden shadow-xl flex flex-col justify-between">
          <div>
            <div class="h-52 relative">
              <img
                src="https://images.unsplash.com/photo-1550355291-bbee04a92027?q=80&w=1200&auto=format&fit=crop"
                alt="Chauffeur Executive Car"
                class="w-full h-full object-cover"
              />
              <div class="absolute inset-0 bg-gradient-to-t from-black/75 via-black/15 to-transparent"></div>
              <div class="absolute bottom-4 left-6 right-6 flex items-end justify-between text-white">
                <div>
                  <span class="font-mono text-[11px] uppercase tracking-wider text-luxury-champagne font-bold">Hire with Driver</span>
                  <h3 class="text-2xl font-extrabold">Chauffeur Drive</h3>
                </div>
                <span class="font-mono text-sm font-bold bg-enterprise-green px-3 py-1 rounded-full">From £56 / trip</span>
              </div>
            </div>
            <div class="p-7 space-y-3 text-sm">
              <div class="flex justify-between py-1.5 border-b border-slate-100 gap-4">
                <span class="text-enterprise-grayText">Age Requirement</span>
                <span class="font-semibold text-enterprise-green text-right">Open to all ages (under-17 welcome)</span>
              </div>
              <div class="flex justify-between py-1.5 border-b border-slate-100 gap-4">
                <span class="text-enterprise-grayText">Airport Arrivals</span>
                <span class="font-semibold text-enterprise-black text-right">Flight Tracking + 45m Free Wait</span>
              </div>
              <div class="flex justify-between py-1.5 gap-4">
                <span class="text-enterprise-grayText">Included Extras</span>
                <span class="font-semibold text-enterprise-black text-right">Fuel, Congestion, Wi-Fi &amp; Water</span>
              </div>
            </div>
          </div>
          <div class="px-7 pb-7">
            <a
              href="search-cars.php?service=chauffeur"
              class="block w-full py-3.5 rounded-xl bg-enterprise-green hover:bg-enterprise-greenDark text-white text-center font-bold text-sm shadow-md transition"
            >
              Book a Chauffeur Journey
            </a>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ========================================================
       4. TRUSTED ACROSS LONDON (QUOTE-FIRST FEEDBACK CARDS)
       ======================================================== -->
  <section class="bg-white py-16">
    <div class="max-w-[1280px] mx-auto px-4 sm:px-8">
      <div class="mb-10">
        <h2 class="text-2xl sm:text-3xl font-extrabold text-enterprise-black tracking-tight">Trusted across London</h2>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <!-- Feedback Card 1 -->
        <div class="why-card-enterprise p-7 flex flex-col justify-between min-h-[260px]">
          <div>
            <div class="text-amber-400 text-base tracking-widest mb-4">★★★★★</div>
            <p class="text-[19px] leading-[1.5] font-medium text-enterprise-black">
              "Flight was 40 minutes late at Heathrow Terminal 5, yet our chauffeur tracked arrivals and waited with zero extra charge."
            </p>
          </div>
          <div class="mt-8 pt-4 border-t border-slate-100 flex items-center gap-3.5">
            <img
              src="https://images.unsplash.com/photo-1573496359142-b8d87734a5a2?q=80&w=300&auto=format&fit=crop"
              alt="Charlotte Davies"
              class="w-11 h-11 rounded-xl object-cover shrink-0 border border-slate-200"
            />
            <div>
              <p class="text-sm font-bold text-enterprise-black">Charlotte Davies</p>
              <p class="text-xs text-enterprise-grayText">Canary Wharf • Chauffeur Drive</p>
            </div>
          </div>
        </div>

        <!-- Feedback Card 2 -->
        <div class="why-card-enterprise p-7 flex flex-col justify-between min-h-[260px]">
          <div>
            <div class="text-amber-400 text-base tracking-widest mb-4">★★★★★</div>
            <p class="text-[19px] leading-[1.5] font-medium text-enterprise-black">
              "The 10-minute payment hold gave me time to confirm my corporate card without losing the Audi A6 Avant. Instant PDF receipt."
            </p>
          </div>
          <div class="mt-8 pt-4 border-t border-slate-100 flex items-center gap-3.5">
            <img
              src="https://images.unsplash.com/photo-1507003211169-0a1dd7228f2d?q=80&w=300&auto=format&fit=crop"
              alt="Daniel Patel"
              class="w-11 h-11 rounded-xl object-cover shrink-0 border border-slate-200"
            />
            <div>
              <p class="text-sm font-bold text-enterprise-black">Daniel Patel</p>
              <p class="text-xs text-enterprise-grayText">Marylebone • Self-Drive Rental</p>
            </div>
          </div>
        </div>

        <!-- Feedback Card 3 -->
        <div class="why-card-enterprise p-7 flex flex-col justify-between min-h-[260px]">
          <div>
            <div class="text-amber-400 text-base tracking-widest mb-4">★★★★★</div>
            <p class="text-[19px] leading-[1.5] font-medium text-enterprise-black">
              "Booked an 8-seater Ford Tourneo by phone from St Pancras. Clear caller check, exact upfront fare, and spotless cabin."
            </p>
          </div>
          <div class="mt-8 pt-4 border-t border-slate-100 flex items-center gap-3.5">
            <img
              src="https://images.unsplash.com/photo-1580489944761-15a19d654956?q=80&w=300&auto=format&fit=crop"
              alt="Rebecca Hughes"
              class="w-11 h-11 rounded-xl object-cover shrink-0 border border-slate-200"
            />
            <div>
              <p class="text-sm font-bold text-enterprise-black">Rebecca Hughes</p>
              <p class="text-xs text-enterprise-grayText">Kensington • Call Centre Desk</p>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- ========================================================
       ARCHITECTURAL FOOTER (SHARED PARTIAL)
       ======================================================== -->
  <?php include __DIR__ . '/partials/footer.html.php'; ?>

  <script>
    (function () {
      const btn = document.getElementById('userMenuButton');
      const menu = document.getElementById('userMenuDropdown');
      if (btn && menu) {
        btn.addEventListener('click', function (e) {
          e.stopPropagation();
          menu.classList.toggle('hidden');
        });
        document.addEventListener('click', function () {
          menu.classList.add('hidden');
        });
      }
    })();
  </script>
</body>
</html>
