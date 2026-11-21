<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $mode === 'register' ? 'Create Account' : 'Sign In' ?> — ECAR Platform</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/ecar-favicon.svg">

  <script src="https://cdn.tailwindcss.com"></script>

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

  <link rel="stylesheet" href="assets/CSS/style.css">
</head>
<body class="bg-[#F4F1EA] text-[#101513] min-h-screen flex flex-col justify-between antialiased font-sans">

  <!-- HEADER -->
  <header class="auren-header-glass text-white sticky top-0 z-40 shadow-2xl">
    <div class="max-w-[1440px] mx-auto px-4 sm:px-8 h-20 flex items-center justify-between gap-4">
      <a href="hero-ev.php" class="flex items-center gap-3 group text-white">
        <div class="brand-mark border-white/80 group-hover:border-emerald-400 transition-colors">
          <span class="font-bold">E</span>
        </div>
        <span class="text-xs sm:text-sm font-black tracking-[0.28em] text-white">ECAR</span>
      </a>
      <a href="<?= htmlspecialchars($redirect) ?>" class="text-xs font-semibold text-slate-300 hover:text-white transition-colors">
        ← Back
      </a>
    </div>
  </header>

  <!-- MAIN AUTH CARD -->
  <main class="flex-1 flex items-center justify-center p-4 sm:p-8">
    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-xl p-6 sm:p-8 space-y-6">

      <div class="space-y-1">
        <p class="text-[11px] font-mono uppercase tracking-widest text-emerald-700 font-bold">
          ECAR MEMBER PORTAL
        </p>
        <h1 class="text-2xl sm:text-3xl font-serif font-semibold text-slate-900">
          <?= $mode === 'register' ? 'Create your account' : 'Sign in to continue' ?>
        </h1>
        <?php if (str_contains($redirect, 'booking.php')): ?>
          <p class="text-xs text-slate-500">
            Please sign in to proceed to payment. Your selected vehicle and route are safely saved.
          </p>
        <?php endif; ?>
      </div>

      <!-- Mode Switcher Tabs -->
      <div class="grid grid-cols-2 gap-1 p-1 bg-slate-100 rounded-xl text-xs font-bold">
        <a
          href="login.php?mode=login&redirect=<?= urlencode($redirect) ?>"
          class="py-2 text-center rounded-lg transition <?= $mode === 'login' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' ?>"
        >
          Sign In
        </a>
        <a
          href="login.php?mode=register&redirect=<?= urlencode($redirect) ?>"
          class="py-2 text-center rounded-lg transition <?= $mode === 'register' ? 'bg-white text-slate-900 shadow-sm' : 'text-slate-500 hover:text-slate-800' ?>"
        >
          Create Account
        </a>
      </div>

      <?php if ($error !== ''): ?>
        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700">
          <?= htmlspecialchars($error) ?>
        </div>
      <?php endif; ?>

      <form action="login.php?mode=<?= htmlspecialchars($mode) ?>" method="POST" class="space-y-4">
        <input type="hidden" name="mode" value="<?= htmlspecialchars($mode) ?>">
        <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

        <?php if ($mode === 'register'): ?>
          <div class="space-y-1.5">
            <label for="full_name" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
              Full Name <span class="text-red-600">*</span>
            </label>
            <input
              type="text"
              id="full_name"
              name="full_name"
              required
              value="<?= htmlspecialchars($fullNameValue) ?>"
              placeholder="e.g. David Miller"
              class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl"
            >
          </div>

          <div class="space-y-1.5">
            <label for="phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
              Phone Number
            </label>
            <input
              type="tel"
              id="phone"
              name="phone"
              value="<?= htmlspecialchars($phoneValue) ?>"
              placeholder="e.g. 07700 900123"
              class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl"
            >
          </div>
        <?php endif; ?>

        <div class="space-y-1.5">
          <label for="email" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
            Email Address <span class="text-red-600">*</span>
          </label>
          <input
            type="email"
            id="email"
            name="email"
            required
            value="<?= htmlspecialchars($emailValue) ?>"
            placeholder="demo@ecar.co.uk"
            class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl"
          >
        </div>

        <div class="space-y-1.5">
          <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
            Password <span class="text-red-600">*</span>
          </label>
          <input
            type="password"
            id="password"
            name="password"
            required
            placeholder="••••••••"
            class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl"
          >
        </div>

        <button
          type="submit"
          class="w-full h-12 auren-cta-btn font-extrabold text-xs sm:text-sm uppercase tracking-wider rounded-xl shadow-md hover:shadow-lg transition-all cursor-pointer"
        >
          <?= $mode === 'register' ? 'Create Account & Continue →' : 'Sign In & Continue →' ?>
        </button>
      </form>

      <?php if ($mode === 'login'): ?>
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200/80 text-[11px] text-emerald-900 font-mono">
          <strong>Demo Account:</strong> demo@ecar.co.uk / password123
        </div>
      <?php endif; ?>

    </div>
  </main>

  <!-- FOOTER -->
  <footer class="bg-white border-t border-slate-200 py-5">
    <div class="max-w-6xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
      <div>© 2026 PrivateHire Cars London Ltd.</div>
      <div>🔒 256-Bit SSL Encrypted</div>
    </div>
  </footer>

</body>
</html>
