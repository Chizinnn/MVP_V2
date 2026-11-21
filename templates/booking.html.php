<?php
// Active vehicle data
$fleetConfig = [
    'saloon' => [
        'key' => 'saloon',
        'indexStr' => '01 / 04',
        'tier' => 'FIRST CLASS',
        'name' => 'Mercedes-Benz S-Class (Saloon)',
        'rateText' => '£40.00 (20h)',
        'price' => 40.00,
        'tagline' => 'The definitive executive saloon',
        'seats' => '5 Seats',
        'luggage' => '2 Suitcases',
        'extraTag' => 'DVLA Verified',
        'img' => 'https://images.unsplash.com/photo-1618843479313-40f8afb4b4d8?q=80&w=800&auto=format&fit=crop'
    ],
    'ev' => [
        'key' => 'ev',
        'indexStr' => '02 / 04',
        'tier' => 'ELECTRIC EV',
        'name' => 'Mercedes-Benz EQS (Luxury EV)',
        'rateText' => '£45.00 (20h)',
        'price' => 45.00,
        'tagline' => 'Silent, whisper-quiet sustainable luxury travel.',
        'seats' => '5 Seats',
        'luggage' => '2 Suitcases',
        'extraTag' => 'Zero emission',
        'img' => 'https://images.unsplash.com/photo-1536700503339-1e4b06520771?q=80&w=800&auto=format&fit=crop'
    ],
    'estate' => [
        'key' => 'estate',
        'indexStr' => '03 / 04',
        'tier' => 'EXECUTIVE TOURING',
        'name' => 'BMW 5 Series Touring (Estate)',
        'rateText' => '£50.00 (20h)',
        'price' => 50.00,
        'tagline' => 'Generous cargo capacity without compromising refined executive comfort.',
        'seats' => '5 Seats',
        'luggage' => '4 Suitcases',
        'extraTag' => 'Spacious boot',
        'img' => 'https://images.unsplash.com/photo-1542282088-72c9c27ed0cd?q=80&w=800&auto=format&fit=crop'
    ],
    'mpv' => [
        'key' => 'mpv',
        'indexStr' => '04 / 04',
        'tier' => 'GROUP MPV',
        'name' => 'Mercedes-Benz V-Class (MPV)',
        'rateText' => '£65.00 (20h)',
        'price' => 65.00,
        'tagline' => 'Spacious mobile boardroom configured for group airport transfers.',
        'seats' => '7 Seats',
        'luggage' => '7 Suitcases',
        'extraTag' => 'Conference seating',
        'img' => 'https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?q=80&w=800&auto=format&fit=crop'
    ]
];

$activeVehKey = $_GET['veh'] ?? 'saloon';
if (!isset($fleetConfig[$activeVehKey])) {
    $activeVehKey = 'saloon';
}
$veh = $fleetConfig[$activeVehKey];

$step = (int)($_GET['step'] ?? 1);
if ($step < 1 || $step > 3) $step = 1;

$pickupStation = $_GET['pickup'] ?? 'London Heathrow Airport (LHR)';
$pickupTime = $_GET['pickup_time'] ?? '13:43';
$pickupDate = $_GET['pickup_date'] ?? date('d/m/Y');
$durationStr = '20 Hours Rental (20h)';

$childSeat = isset($_GET['addon_child_seat']);
$extraDriver = isset($_GET['addon_extra_driver']);

$totalPrice = $veh['price'];
if ($childSeat) $totalPrice += 5.00;
if ($extraDriver) $totalPrice += 10.00;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Choose Your Vehicle — The Suite Checkout | ECAR</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/ecar-favicon.svg">
  
  <!-- Tailwind CSS CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  
  <!-- Google Fonts: Manrope, Playfair Display, DM Mono, Inter -->
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@300;400;500&family=Manrope:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500&family=Inter:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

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
<body class="bg-[#F4F1EA] text-[#101513] min-h-screen flex flex-col justify-between">

  <!-- THE SUITE CONTAINER -->
  <div class="suite-fullscreen-page !relative !inset-auto !z-auto max-w-[1440px] mx-auto p-4 sm:p-6 lg:p-8 w-full">
    
    <!-- Top Heading Bar -->
    <div class="suite-checkout-heading">
      <div>
        <a href="hero-ev.php" class="suite-back-link">
          <span>←</span>
          <span>Modify route or dates</span>
        </a>
        <p class="suite-kicker">STEP <?= $step ?> OF 3 · <?= $step === 1 ? 'FLEET SELECTION' : ($step === 2 ? 'DRIVER & LICENCE' : 'SECURE PAYMENT') ?></p>
        <h2 class="suite-title"><?= $step === 1 ? 'Choose your vehicle.' : ($step === 2 ? 'Driver Details & Verification' : 'Confirm & Secure Payment') ?></h2>
      </div>

      <div class="flex items-center gap-6">
        <div class="suite-journey-summary hidden md:flex">
          <div class="suite-summary-time !border-l-0 !pl-0">
            <div class="flex items-center">
              <small>Pick-up</small>
              <span class="text-[9px] font-mono font-semibold text-[#173d31] bg-[#173d31]/10 px-1.5 py-0.5 rounded ml-2"><?= htmlspecialchars($durationStr) ?></span>
            </div>
            <strong><?= htmlspecialchars($pickupTime) ?></strong>
          </div>
        </div>
      </div>
    </div>

    <!-- Stepper Navigation Pills Bar -->
    <div class="suite-stepper-bar">
      <div class="flex items-center gap-3 sm:gap-6">
        <a href="booking.php?step=1&veh=<?= urlencode($activeVehKey) ?>" class="suite-step-pill <?= $step === 1 ? 'active' : '' ?>">
          <span class="suite-step-num">1</span>
          <span class="suite-step-name">1. Choose Vehicle</span>
        </a>
        <span class="text-slate-300 text-xs">→</span>
        <a href="booking.php?step=2&veh=<?= urlencode($activeVehKey) ?>" class="suite-step-pill <?= $step === 2 ? 'active' : ($step < 2 ? 'locked' : '') ?>">
          <span class="suite-step-num">2</span>
          <span class="suite-step-name">2. Driver & Licence</span>
        </a>
        <span class="text-slate-300 text-xs">→</span>
        <a href="booking.php?step=3&veh=<?= urlencode($activeVehKey) ?>" class="suite-step-pill <?= $step === 3 ? 'active' : ($step < 3 ? 'locked' : '') ?>">
          <span class="suite-step-num">3</span>
          <span class="suite-step-name">3. Secure Payment</span>
        </a>
      </div>
    </div>

    <?php if ($step === 1): ?>
      <!-- ========================================================
           STEP 1: VEHICLE & EXTRAS SELECTION
           ======================================================== -->
      <div id="checkoutStep1" class="suite-step-grid">
        
        <!-- Left Column: Vehicle Showcase -->
        <section class="suite-showcase">
          <div class="suite-car-image-container" style="background-image: url('<?= htmlspecialchars($veh['img']) ?>');">
            <div class="suite-car-shade"></div>
            
            <div class="suite-car-topline">
              <span class="suite-live-badge">
                <i class="suite-live-dot"></i> CONFIRMED AVAILABLE
              </span>
              <span><?= htmlspecialchars($veh['indexStr']) ?></span>
            </div>

            <div class="suite-car-caption">
              <p class="suite-car-kicker"><?= htmlspecialchars($veh['tier']) ?></p>
              <h3 class="suite-car-title"><?= htmlspecialchars($veh['name']) ?></h3>
              <span class="suite-car-tagline"><?= htmlspecialchars($veh['tagline']) ?></span>
            </div>
          </div>

          <!-- Bottom Spec Strip -->
          <div class="suite-spec-strip">
            <div class="suite-spec-item">
              <div>
                <small>Capacity</small>
                <span><?= htmlspecialchars($veh['seats']) ?></span>
              </div>
            </div>
            <div class="suite-spec-item">
              <div>
                <small>Luggage</small>
                <span><?= htmlspecialchars($veh['luggage']) ?></span>
              </div>
            </div>
            <div class="suite-spec-item">
              <div>
                <small>Insurance</small>
                <span><?= htmlspecialchars($veh['extraTag']) ?></span>
              </div>
            </div>
          </div>
        </section>

        <!-- Right Column: Select Vehicle Category + Add-ons + CTA -->
        <section class="suite-fleet-panel flex flex-col justify-between">
          <div>
            <div class="suite-panel-header">
              <span>SELECT VEHICLE CATEGORY</span>
              <span>RATE (20H)</span>
            </div>

            <!-- Vehicle Category Options -->
            <div class="suite-fleet-list">
              <?php foreach ($fleetConfig as $k => $c): ?>
                <?php $isSelected = ($k === $activeVehKey); ?>
                <a 
                  href="booking.php?step=1&veh=<?= urlencode($k) ?><?= $childSeat ? '&addon_child_seat=1' : '' ?><?= $extraDriver ? '&addon_extra_driver=1' : '' ?>" 
                  class="suite-fleet-option <?= $isSelected ? 'selected' : '' ?> block"
                >
                  <div class="flex items-center justify-between w-full">
                    <div class="flex items-center gap-3">
                      <span class="suite-radio-dot"><?= $isSelected ? '<i></i>' : '' ?></span>
                      <span>
                        <strong class="block text-slate-900"><?= htmlspecialchars($c['name']) ?></strong>
                        <small class="block text-slate-500"><?= htmlspecialchars($c['seats']) ?> · <?= htmlspecialchars($c['extraTag']) ?></small>
                      </span>
                    </div>
                    <b class="text-slate-900 font-mono"><?= htmlspecialchars($c['rateText']) ?></b>
                  </div>
                </a>
              <?php endforeach; ?>
            </div>

            <!-- Included Amenities -->
            <div class="suite-amenities">
              <p>Included with Self-Drive Rental</p>
              <div class="suite-amenity-item">
                <span class="tick">✓</span>
                <span>Unlimited UK mileage included</span>
              </div>
              <div class="suite-amenity-item">
                <span class="tick">✓</span>
                <span>24/7 Roadside breakdown recovery</span>
              </div>
              <div class="suite-amenity-item">
                <span class="tick">✓</span>
                <span>DVLA licence check included</span>
              </div>
            </div>

            <!-- Optional Add-ons Form -->
            <form action="booking.php" method="GET" class="mt-4 pt-3 border-t border-black/10">
              <input type="hidden" name="step" value="2">
              <input type="hidden" name="veh" value="<?= htmlspecialchars($activeVehKey) ?>">
              <input type="hidden" name="pickup" value="<?= htmlspecialchars($pickupStation) ?>">

              <p class="text-[11px] font-bold uppercase tracking-wider text-[#101513] mb-2 font-mono">Optional Add-ons</p>
              <div class="space-y-1.5">
                <label class="flex items-center justify-between p-2.5 rounded-lg bg-[#f4f1ea] border border-black/10 cursor-pointer text-xs select-none">
                  <span class="flex items-center gap-2">
                    <input type="checkbox" name="addon_child_seat" value="1" <?= $childSeat ? 'checked' : '' ?> class="accent-emerald-700 w-4 h-4 cursor-pointer">
                    <span class="font-medium text-slate-800">Child Safety Seat (Group 0+/1/2)</span>
                  </span>
                  <span class="font-bold text-slate-900">+£5.00/d</span>
                </label>
                <label class="flex items-center justify-between p-2.5 rounded-lg bg-[#f4f1ea] border border-black/10 cursor-pointer text-xs select-none">
                  <span class="flex items-center gap-2">
                    <input type="checkbox" name="addon_extra_driver" value="1" <?= $extraDriver ? 'checked' : '' ?> class="accent-emerald-700 w-4 h-4 cursor-pointer">
                    <span class="font-medium text-slate-800">Additional Authorized Driver</span>
                  </span>
                  <span class="font-bold text-slate-900">+£10.00/d</span>
                </label>
              </div>

              <!-- Step 1 Bottom Action Row -->
              <div class="pt-5 mt-5 border-t border-black/10 flex items-center justify-between gap-4">
                <div>
                  <small class="text-[11px] text-slate-500 uppercase block font-mono">Estimated Total (Incl. VAT)</small>
                  <strong class="text-xl font-mono text-[#101513] font-bold">£<?= number_format($totalPrice, 2) ?></strong>
                </div>
                <button type="submit" class="suite-cta-btn px-6 py-3.5 rounded-xl font-bold flex items-center gap-2 cursor-pointer">
                  <span>Continue to Driver & Licence</span>
                  <span>→</span>
                </button>
              </div>
            </form>

          </div>
        </section>

      </div>

    <?php elseif ($step === 2): ?>
      <!-- ========================================================
           STEP 2: DRIVER & LICENCE DETAILS
           ======================================================== -->
      <div id="checkoutStep2" class="suite-step-grid">
        <!-- Left: Selected Vehicle Recap -->
        <section class="bg-[#141a18] text-white p-6 sm:p-8 flex flex-col justify-between rounded-xl">
          <div class="space-y-6">
            <div class="flex items-center justify-between border-b border-white/10 pb-4">
              <span class="text-xs font-mono tracking-widest text-emerald-400 uppercase">SELECTED VEHICLE</span>
              <a href="booking.php?step=1&veh=<?= urlencode($activeVehKey) ?>" class="text-xs text-slate-400 hover:text-white underline cursor-pointer">Change Vehicle</a>
            </div>

            <div class="space-y-3">
              <div class="w-full h-44 rounded-xl bg-cover bg-center border border-white/10 relative overflow-hidden" style="background-image: url('<?= htmlspecialchars($veh['img']) ?>');">
                <span class="absolute top-2.5 left-2.5 bg-black/70 text-emerald-400 text-[10px] font-mono font-bold px-2 py-0.5 rounded">CONFIRMED ALLOCATION</span>
              </div>
              <h3 class="text-xl font-serif text-white"><?= htmlspecialchars($veh['name']) ?></h3>
              <p class="text-xs text-slate-400"><?= htmlspecialchars($veh['seats']) ?> · <?= htmlspecialchars($veh['luggage']) ?> · Unlimited Mileage</p>
            </div>

            <div class="bg-black/40 rounded-xl p-4 space-y-3 border border-white/10 text-xs">
              <div class="flex justify-between border-b border-white/10 pb-2">
                <span class="text-slate-400">Pick-up Station</span>
                <strong class="text-white text-right"><?= htmlspecialchars($pickupStation) ?></strong>
              </div>
              <div class="flex justify-between border-b border-white/10 pb-2">
                <span class="text-slate-400">Rental Duration</span>
                <strong class="text-emerald-400 font-mono"><?= htmlspecialchars($durationStr) ?></strong>
              </div>
            </div>
          </div>

          <div class="pt-6 border-t border-white/10 text-xs text-slate-400 space-y-1">
            <p class="flex items-center gap-2"><span class="text-emerald-400">✓</span> DVLA Licence Check is required before hand-over.</p>
            <p class="flex items-center gap-2"><span class="text-emerald-400">✓</span> 100% Secure & encrypted upload.</p>
          </div>
        </section>

        <!-- Right: Driver Details Form -->
        <section class="suite-concierge-panel overflow-y-auto">
          <form action="booking.php" method="GET">
            <input type="hidden" name="step" value="3">
            <input type="hidden" name="veh" value="<?= htmlspecialchars($activeVehKey) ?>">
            <input type="hidden" name="pickup" value="<?= htmlspecialchars($pickupStation) ?>">

            <div class="suite-panel-header">
              <span>DRIVER DETAILS & LICENCE CHECK</span>
              <span class="text-[9px] text-[#7a807c] font-mono">STEP 2 OF 3</span>
            </div>

            <div class="suite-input-grid-2">
              <div class="suite-field">
                <label class="suite-field-label">First Name *</label>
                <input name="first_name" type="text" placeholder="Driver's first name" class="suite-underline-input" required value="David">
              </div>
              <div class="suite-field">
                <label class="suite-field-label">Last Name *</label>
                <input name="last_name" type="text" placeholder="Driver's surname" class="suite-underline-input" required value="Miller">
              </div>
            </div>

            <div class="suite-input-grid-2 mt-4">
              <div class="suite-field">
                <label class="suite-field-label">Mobile (For Collection SMS) *</label>
                <input name="phone" type="tel" placeholder="07700 900 123" class="suite-underline-input" required value="07700900123">
              </div>
              <div class="suite-field">
                <label class="suite-field-label">Email for Booking Receipt *</label>
                <input name="email" type="email" placeholder="name@example.co.uk" class="suite-underline-input" required value="david.miller@london.co.uk">
              </div>
            </div>

            <div class="suite-field mt-4">
              <label class="suite-field-label">Billing Postcode / Address *</label>
              <input name="address" type="text" placeholder="e.g. 10 Downing Street, London SW1A 2AA" class="suite-underline-input" required value="10 Mayfair, London W1J 8DX">
            </div>

            <div class="suite-field mt-4">
              <label class="suite-field-label">Driving Licence Number</label>
              <input name="licence_no" type="text" placeholder="e.g. SMITH850123AB9CD" class="suite-underline-input uppercase font-mono text-xs" value="MILLE901234DM890">
            </div>

            <!-- Step 2 Navigation Buttons -->
            <div class="pt-5 mt-5 border-t border-black/10 flex items-center justify-between gap-3">
              <a href="booking.php?step=1&veh=<?= urlencode($activeVehKey) ?>" class="px-4 py-3 rounded-xl border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-100 transition cursor-pointer">
                ← Back to Vehicle
              </a>
              <button type="submit" class="suite-cta-btn px-6 py-3.5 rounded-xl font-bold flex items-center gap-2">
                <span>Continue to Payment</span>
                <span>→</span>
              </button>
            </div>
          </form>
        </section>
      </div>

    <?php elseif ($step === 3): ?>
      <!-- ========================================================
           STEP 3: SECURE PAYMENT & FINAL CONFIRMATION
           ======================================================== -->
      <div id="checkoutStep3" class="suite-step-grid">
        <!-- Left: Order Manifest -->
        <section class="bg-[#141a18] text-white p-6 sm:p-8 flex flex-col justify-between rounded-xl">
          <div class="space-y-6">
            <div class="flex items-center justify-between border-b border-white/10 pb-4">
              <span class="text-xs font-mono tracking-widest text-emerald-400 uppercase">ORDER MANIFEST</span>
              <span class="text-[10px] font-mono bg-emerald-900/60 text-emerald-300 border border-emerald-600/40 px-2 py-0.5 rounded">READY TO LOCK</span>
            </div>

            <div class="space-y-2">
              <h3 class="text-xl font-serif text-white"><?= htmlspecialchars($veh['name']) ?></h3>
              <p class="text-xs text-slate-400">Unlimited UK Mileage · Self-Drive Portal</p>
            </div>

            <div class="bg-black/40 rounded-xl p-4 space-y-2.5 border border-white/10 text-xs">
              <div class="flex justify-between border-b border-white/10 pb-2">
                <span class="text-slate-400">Route</span>
                <strong class="text-white text-right"><?= htmlspecialchars($pickupStation) ?></strong>
              </div>
              <div class="flex justify-between border-b border-white/10 pb-2">
                <span class="text-slate-400">Rental Duration</span>
                <strong class="text-white text-right"><?= htmlspecialchars($durationStr) ?></strong>
              </div>
              <div class="flex justify-between">
                <span class="text-slate-400">Licence Status</span>
                <span class="text-[10px] font-mono font-bold text-emerald-400 bg-emerald-950 px-2 py-0.5 rounded">✓ Verified</span>
              </div>
            </div>
          </div>

          <div class="pt-6 border-t border-white/10 text-xs text-slate-400 space-y-1">
            <p class="flex items-center gap-2"><span class="text-emerald-400">✓</span> Free cancellation up to 24h prior to pickup.</p>
            <p class="flex items-center gap-2"><span class="text-emerald-400">✓</span> Instant vehicle reservation held under your name.</p>
          </div>
        </section>

        <!-- Right: Payment & Confirm -->
        <aside class="suite-concierge-panel flex flex-col justify-between">
          <form action="booking.php" method="POST">
            <input type="hidden" name="action" value="process_payment">
            <input type="hidden" name="veh_name" value="<?= htmlspecialchars($veh['name']) ?>">
            <input type="hidden" name="pickup" value="<?= htmlspecialchars($pickupStation) ?>">
            <input type="hidden" name="total_amount" value="<?= htmlspecialchars($totalPrice) ?>">

            <div>
              <div class="suite-panel-header">
                <span>SECURE PAYMENT</span>
                <span class="text-[9px] text-[#7a807c] font-mono">256-BIT SSL ENCRYPTION</span>
              </div>

              <!-- Price Breakdown -->
              <div class="suite-price-table mt-4">
                <div class="suite-price-row">
                  <span>Standard Fixed Fare</span>
                  <strong>£<?= number_format($veh['price'], 2) ?></strong>
                </div>
                <div class="suite-price-row text-emerald-800">
                  <span>15% Online Advance Discount</span>
                  <strong>-£<?= number_format($veh['price'] * 0.15, 2) ?></strong>
                </div>
                <div class="suite-price-total">
                  <span>
                    Total
                    <small>INCL. VAT</small>
                  </span>
                  <strong>£<?= number_format($totalPrice * 0.85 * 1.20, 2) ?></strong>
                </div>
              </div>
            </div>

            <!-- Action -->
            <div class="pt-4 border-t border-black/10 mt-6">
              <div class="flex items-center justify-between gap-3 mb-3">
                <a href="booking.php?step=2&veh=<?= urlencode($activeVehKey) ?>" class="px-4 py-3 rounded-xl border border-slate-300 text-slate-700 font-bold text-xs hover:bg-slate-100 transition cursor-pointer">
                  ← Back to Driver
                </a>
                <button type="submit" class="suite-cta-btn flex-1 py-3.5 rounded-xl font-bold flex items-center justify-center gap-2 cursor-pointer">
                  <span>Confirm & Pay</span>
                  <span class="font-mono">£<?= number_format($totalPrice * 0.85 * 1.20, 2) ?></span>
                  <span>→</span>
                </button>
              </div>
              <p class="suite-security-subtext">
                <span>🔒 Secure 256-Bit SSL · Free cancellation 24h · 24/7 Helpline: 020 7946 0990</span>
              </p>
            </div>
          </form>
        </aside>
      </div>

    <?php endif; ?>

  </div>

</body>
</html>
