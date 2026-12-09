<?php
$pageTitles = [
    'login' => 'Sign in',
    'register' => 'Create your account',
    'activate_sent' => 'Activate your account',
    'activate' => 'Account activation',
    'forgot' => 'Forgot password',
    'reset' => 'Reset password',
    'profile' => 'Complete contact information',
    'change_password' => 'Set a new password',
];
$cardTitle = $pageTitles[$mode] ?? 'Sign in';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($cardTitle) ?> — ECAR Platform</title>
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
    <div class="w-full max-w-md bg-white rounded-2xl border border-slate-200 shadow-xl p-6 sm:p-8 space-y-5">

      <div class="space-y-1">
        <h1 class="text-2xl sm:text-3xl text-center font-serif font-semibold text-slate-900">
          <?= htmlspecialchars($cardTitle) ?>
        </h1>
        <?php if (str_contains($redirect, 'booking.php') && in_array($mode, ['login', 'register'], true)): ?>
          <p class="text-xs text-slate-500 text-center">
            Please sign in to enter your journey route and complete your booking.
          </p>
        <!-- [US-01b AC2] Required profile completion screen when booking with an incomplete profile -->
      <?php elseif ($mode === 'profile'): ?>
          <p class="text-xs text-slate-500 text-center">
            Please complete your contact details before entering your journey route.
          </p>
        <?php elseif ($mode === 'change_password'): ?>
          <p class="text-xs text-slate-500 text-center">
            You signed in with a temporary password. Please choose a new password to continue.
          </p>
        <?php endif; ?>
      </div>

      <?php if ($error !== ''): ?>
        <div class="p-3 rounded-xl bg-red-50 border border-red-200 text-xs font-semibold text-red-700 space-y-2">
          <p><?= htmlspecialchars($error) ?></p>
          <?php if ($pendingActivationEmail !== '' && $mode === 'login'): ?>
            <form action="login.php" method="POST">
              <input type="hidden" name="action" value="resend_activation">
              <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
              <input type="hidden" name="email" value="<?= htmlspecialchars($pendingActivationEmail) ?>">
              <button type="submit" class="underline font-bold text-red-800 hover:text-red-950 cursor-pointer">
                Resend activation email →
              </button>
            </form>
          <?php endif; ?>
        </div>
      <?php endif; ?>

      <?php if ($success !== ''): ?>
        <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-xs font-semibold text-emerald-800">
          <?= htmlspecialchars($success) ?>
        </div>
      <?php endif; ?>

      <?php if (!empty($demoEmailNotice)): ?>
        <div class="p-3.5 rounded-xl bg-slate-900 text-white text-xs space-y-1.5 border border-slate-700">
          <div class="flex items-center justify-between text-[10px] font-mono uppercase tracking-wider text-emerald-400">
            <span>Demo Email Inbox</span>
            <span><?= htmlspecialchars($demoEmailNotice['title']) ?></span>
          </div>
          <p class="text-slate-300">To: <strong class="text-white"><?= htmlspecialchars($demoEmailNotice['to']) ?></strong></p>
          <a href="<?= htmlspecialchars($demoEmailNotice['link']) ?>" class="inline-block mt-1 font-bold text-emerald-400 hover:text-emerald-300 underline">
            <?= htmlspecialchars($demoEmailNotice['linkLabel']) ?>
          </a>
        </div>
      <?php endif; ?>

      <!-- [US-01a AC1/AC3] [US-02 AC1/AC5] Sign In / Register form with submit loading state -->
      <?php if ($mode === 'login' || $mode === 'register'): ?>
        <form action="login.php?mode=<?= htmlspecialchars($mode) ?>" method="POST" class="space-y-4" onsubmit="var b=this.querySelector('button[type=submit]'); if(b){b.disabled=true; b.textContent='<?= $mode === 'register' ? 'Creating account...' : 'Signing in...' ?>';}">
          <input type="hidden" name="action" value="<?= htmlspecialchars($mode) ?>">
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
                class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl <?= isset($fieldErrors['full_name']) ? 'border-red-500 bg-red-50/40' : '' ?>"
              >
              <?php if (isset($fieldErrors['full_name'])): ?>
                <p class="text-xs font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['full_name']) ?></p>
              <?php endif; ?>
            </div>

            <div class="space-y-1.5">
              <label for="dob" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                Date of Birth <span class="text-red-600">*</span>
              </label>
              <input
                type="text"
                id="dob"
                name="dob"
                required
                maxlength="10"
                pattern="\d{2}/\d{2}/\d{4}"
                value="<?= htmlspecialchars($dobValue) ?>"
                placeholder="DD/MM/YYYY"
                class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl <?= isset($fieldErrors['dob']) ? 'border-red-500 bg-red-50/40' : '' ?>"
              >
              <?php if (isset($fieldErrors['dob'])): ?>
                <p class="text-xs font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['dob']) ?></p>
              <?php endif; ?>
            </div>
            <p class="text-[11px] text-slate-500 -mt-2">DoB format: DD/MM/YYYY (must be a valid date in the past).</p>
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
              class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl <?= isset($fieldErrors['email']) ? 'border-red-500 bg-red-50/40' : '' ?>"
            >
            <?php if (isset($fieldErrors['email'])): ?>
              <p class="text-xs font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['email']) ?></p>
            <?php endif; ?>
          </div>

          <div class="space-y-1.5">
            <div class="flex items-center justify-between">
              <label for="password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                Password <span class="text-red-600">*</span>
              </label>
              <?php if ($mode === 'login'): ?>
                <a href="login.php?mode=forgot&amp;redirect=<?= urlencode($redirect) ?>" class="text-[11px] font-bold text-emerald-700 hover:text-emerald-800 hover:underline">
                  Forgot password?
                </a>
              <?php endif; ?>
            </div>
            <div class="relative">
              <input
                type="password"
                id="password"
                name="password"
                required
                <?= $mode === 'register' ? 'minlength="8"' : '' ?>
                placeholder="••••••••"
                class="enterprise-field-input w-full h-11 pl-4 pr-14 text-sm font-semibold rounded-xl <?= isset($fieldErrors['password']) ? 'border-red-500 bg-red-50/40' : '' ?>"
              >
              <button
                type="button"
                onclick="togglePassword('password', this)"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-500 hover:text-emerald-700 cursor-pointer"
              >
                Show
              </button>
            </div>
            <?php if (isset($fieldErrors['password'])): ?>
              <p class="text-xs font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['password']) ?></p>
            <?php endif; ?>
            <?php if ($mode === 'register'): ?>
              <p class="text-[11px] text-slate-500">At least 8 characters, including 1 uppercase letter, 1 number, and 1 special character.</p>
            <?php endif; ?>
          </div>

          <?php if ($mode === 'register'): ?>
            <div class="space-y-1.5">
              <label for="confirm_password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                Confirm Password <span class="text-red-600">*</span>
              </label>
              <div class="relative">
                <input
                  type="password"
                  id="confirm_password"
                  name="confirm_password"
                  required
                  minlength="8"
                  placeholder="Re-enter password"
                  class="enterprise-field-input w-full h-11 pl-4 pr-14 text-sm font-semibold rounded-xl <?= isset($fieldErrors['confirm_password']) ? 'border-red-500 bg-red-50/40' : '' ?>"
                >
                <button
                  type="button"
                  onclick="togglePassword('confirm_password', this)"
                  class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-500 hover:text-emerald-700 cursor-pointer"
                >
                  Show
                </button>
              </div>
              <?php if (isset($fieldErrors['confirm_password'])): ?>
                <p class="text-xs font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['confirm_password']) ?></p>
              <?php endif; ?>
            </div>
          <?php endif; ?>

          <button
            type="submit"
            class="w-full h-12 auren-cta-btn font-extrabold text-xs sm:text-sm uppercase tracking-wider rounded-xl shadow-md hover:shadow-lg transition-all cursor-pointer disabled:opacity-60 disabled:cursor-not-allowed"
          >
            <?= $mode === 'register' ? 'Create Account & Send Activation →' : 'Sign In & Continue →' ?>
          </button>
        </form>

        <div class="text-center text-xs sm:text-sm text-slate-600 pt-1">
          <?php if ($mode === 'login'): ?>
            <span>Don't have an account?</span>
            <a href="login.php?mode=register&amp;redirect=<?= urlencode($redirect) ?>" class="font-bold text-emerald-700 hover:text-emerald-800 hover:underline ml-1">
              Create Account
            </a>
          <?php else: ?>
            <span>Already have an account?</span>
            <a href="login.php?mode=login&amp;redirect=<?= urlencode($redirect) ?>" class="font-bold text-emerald-700 hover:text-emerald-800 hover:underline ml-1">
              Sign In
            </a>
          <?php endif; ?>
        </div>

        <?php if ($mode === 'login'): ?>
          <div class="p-3 rounded-xl bg-emerald-50 border border-emerald-200/80 text-[11px] text-emerald-900 font-mono">
            <strong>Demo Account:</strong> demo@ecar.co.uk / Password123@<br>
            <strong>Staff:</strong> admin@ecar.co.uk · staff@ (Password123@)
          </div>
        <?php endif; ?>

      <!-- [US-01a AC5] [US-02 AC3] Account activation reminder & resend email screen -->
      <?php elseif ($mode === 'activate_sent' || $mode === 'activate'): ?>
        <form action="login.php" method="POST" class="space-y-4">
          <input type="hidden" name="action" value="resend_activation">
          <input type="hidden" name="mode" value="activate_sent">
          <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

          <div class="space-y-1.5">
            <label for="resend_email" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
              Email Address <span class="text-red-600">*</span>
            </label>
            <input
              type="email"
              id="resend_email"
              name="email"
              required
              value="<?= htmlspecialchars($pendingActivationEmail !== '' ? $pendingActivationEmail : $emailValue) ?>"
              placeholder="you@example.com"
              class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl"
            >
          </div>

          <button
            type="submit"
            class="w-full h-11 rounded-xl border border-emerald-700 text-emerald-800 hover:bg-emerald-50 font-bold text-xs uppercase tracking-wider transition cursor-pointer"
          >
            Resend Activation Email
          </button>
        </form>

        <div class="text-center text-xs text-slate-600">
          <a href="login.php?mode=login&amp;redirect=<?= urlencode($redirect) ?>" class="font-bold text-emerald-700 hover:underline">
            ← Back to Sign In
          </a>
        </div>

      <!-- [US-04 AC1/AC2] Forgot password link request form -->
      <?php elseif ($mode === 'forgot'): ?>
        <form action="login.php?mode=forgot" method="POST" class="space-y-4">
          <input type="hidden" name="action" value="forgot">
          <input type="hidden" name="mode" value="forgot">
          <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

          <div class="space-y-1.5">
            <label for="forgot_email" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
              Registered Email <span class="text-red-600">*</span>
            </label>
            <input
              type="email"
              id="forgot_email"
              name="email"
              required
              value="<?= htmlspecialchars($emailValue) ?>"
              placeholder="demo@ecar.co.uk"
              class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl"
            >
          </div>

          <button
            type="submit"
            class="w-full h-12 auren-cta-btn font-extrabold text-xs sm:text-sm uppercase tracking-wider rounded-xl shadow-md hover:shadow-lg transition-all cursor-pointer"
          >
            Send Reset Link →
          </button>
        </form>

        <div class="text-center text-xs text-slate-600">
          <a href="login.php?mode=login&amp;redirect=<?= urlencode($redirect) ?>" class="font-bold text-emerald-700 hover:underline">
            ← Back to Sign In
          </a>
        </div>

      <!-- [US-04 AC3/AC6] New password form (shown only when reset token is valid; otherwise offers requesting a new link) -->
      <?php elseif ($mode === 'reset'): ?>
        <?php if ($resetTokenValid): ?>
          <form action="login.php?mode=reset" method="POST" class="space-y-4">
            <input type="hidden" name="action" value="reset">
            <input type="hidden" name="mode" value="reset">
            <input type="hidden" name="token" value="<?= htmlspecialchars($tokenParam) ?>">
            <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

            <div class="space-y-1.5">
              <label for="new_password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                New Password <span class="text-red-600">*</span>
              </label>
              <div class="relative">
                <input
                  type="password"
                  id="new_password"
                  name="new_password"
                  required
                  minlength="8"
                  placeholder="At least 8 characters"
                  class="enterprise-field-input w-full h-11 pl-4 pr-14 text-sm font-semibold rounded-xl"
                >
                <button
                  type="button"
                  onclick="togglePassword('new_password', this)"
                  class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-500 hover:text-emerald-700 cursor-pointer"
                >
                  Show
                </button>
              </div>
              <p class="text-[11px] text-slate-500">At least 8 characters, including 1 uppercase letter, 1 number, and 1 special character.</p>
            </div>

            <div class="space-y-1.5">
              <label for="confirm_password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                Confirm New Password <span class="text-red-600">*</span>
              </label>
              <div class="relative">
                <input
                  type="password"
                  id="confirm_password"
                  name="confirm_password"
                  required
                  minlength="8"
                  placeholder="Re-enter password"
                  class="enterprise-field-input w-full h-11 pl-4 pr-14 text-sm font-semibold rounded-xl"
                >
                <button
                  type="button"
                  onclick="togglePassword('confirm_password', this)"
                  class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-500 hover:text-emerald-700 cursor-pointer"
                >
                  Show
                </button>
              </div>
            </div>

            <button
              type="submit"
              class="w-full h-12 auren-cta-btn font-extrabold text-xs sm:text-sm uppercase tracking-wider rounded-xl shadow-md hover:shadow-lg transition-all cursor-pointer"
            >
              Update Password →
            </button>
          </form>
        <?php else: ?>
          <div class="text-center text-xs text-slate-600">
            <a href="login.php?mode=forgot&amp;redirect=<?= urlencode($redirect) ?>" class="font-bold text-emerald-700 hover:underline">
              Request a new reset link →
            </a>
          </div>
        <?php endif; ?>

      <?php elseif ($mode === 'change_password'): ?>
        <!-- [US-24b AC6] Force temporary password change on first sign-in -->
        <form action="login.php?mode=change_password" method="POST" class="space-y-4" onsubmit="this.querySelector('button[type=submit]').disabled = true;">
          <input type="hidden" name="action" value="change_password">
          <input type="hidden" name="mode" value="change_password">
          <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

          <div class="space-y-1.5">
            <label for="cp_new_password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
              New Password <span class="text-red-600">*</span>
            </label>
            <div class="relative">
              <input type="password" id="cp_new_password" name="new_password" required minlength="8" placeholder="At least 8 characters"
                class="enterprise-field-input w-full h-11 pl-4 pr-14 text-sm font-semibold rounded-xl">
              <button type="button" onclick="togglePassword('cp_new_password', this)"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-500 hover:text-emerald-700 cursor-pointer">Show</button>
            </div>
            <p class="text-[11px] text-slate-500">At least 8 characters, including 1 uppercase letter, 1 number, and 1 special character.</p>
          </div>

          <div class="space-y-1.5">
            <label for="cp_confirm_password" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
              Confirm New Password <span class="text-red-600">*</span>
            </label>
            <div class="relative">
              <input type="password" id="cp_confirm_password" name="confirm_password" required minlength="8" placeholder="Re-enter password"
                class="enterprise-field-input w-full h-11 pl-4 pr-14 text-sm font-semibold rounded-xl">
              <button type="button" onclick="togglePassword('cp_confirm_password', this)"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-[11px] font-bold text-slate-500 hover:text-emerald-700 cursor-pointer">Show</button>
            </div>
          </div>

          <button type="submit"
            class="w-full h-12 auren-cta-btn font-extrabold text-xs sm:text-sm uppercase tracking-wider rounded-xl shadow-md hover:shadow-lg transition-all cursor-pointer disabled:opacity-60">
            Save New Password →
          </button>
          <p class="text-center text-xs text-slate-500">
            <a href="login.php?action=logout&amp;redirect=hero-ev.php" class="font-bold text-slate-600 hover:underline">Sign out</a>
          </p>
        </form>

      <!-- [US-01b AC2] Required profile completion screen when booking with an incomplete profile -->
      <?php elseif ($mode === 'profile'): ?>
        <form action="login.php?mode=profile" method="POST" class="space-y-4">
          <input type="hidden" name="action" value="profile">
          <input type="hidden" name="mode" value="profile">
          <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">

          <div class="space-y-1.5">
            <label for="profile_full_name" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
              Full Name <span class="text-red-600">*</span>
            </label>
            <input
              type="text"
              id="profile_full_name"
              name="full_name"
              required
              value="<?= htmlspecialchars($fullNameValue) ?>"
              class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl <?= isset($fieldErrors['full_name']) ? 'border-red-500 bg-red-50/40' : '' ?>"
            >
            <?php if (isset($fieldErrors['full_name'])): ?>
              <p class="text-xs font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['full_name']) ?></p>
            <?php endif; ?>
          </div>

          <div class="space-y-1.5">
            <label for="profile_email" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
              Email Address <span class="text-red-600">*</span>
            </label>
            <input
              type="email"
              id="profile_email"
              name="email"
              required
              value="<?= htmlspecialchars($emailValue !== '' ? $emailValue : ($_SESSION['user']['email'] ?? '')) ?>"
              class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl <?= isset($fieldErrors['email']) ? 'border-red-500 bg-red-50/40' : '' ?>"
            >
            <?php if (isset($fieldErrors['email'])): ?>
              <p class="text-xs font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['email']) ?></p>
            <?php endif; ?>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1.5">
              <label for="profile_phone" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                Phone Number <span class="text-red-600">*</span>
              </label>
              <input
                type="tel"
                id="profile_phone"
                name="phone"
                required
                value="<?= htmlspecialchars($phoneValue) ?>"
                placeholder="07700 900123"
                class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl <?= isset($fieldErrors['phone']) ? 'border-red-500 bg-red-50/40' : '' ?>"
              >
              <?php if (isset($fieldErrors['phone'])): ?>
                <p class="text-xs font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['phone']) ?></p>
              <?php endif; ?>
            </div>
            <div class="space-y-1.5">
              <label for="profile_dob" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                Date of Birth <span class="text-red-600">*</span>
              </label>
              <input
                type="text"
                id="profile_dob"
                name="dob"
                required
                maxlength="10"
                pattern="\d{2}/\d{2}/\d{4}"
                value="<?= htmlspecialchars($dobValue) ?>"
                placeholder="DD/MM/YYYY"
                class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl <?= isset($fieldErrors['dob']) ? 'border-red-500 bg-red-50/40' : '' ?>"
              >
              <?php if (isset($fieldErrors['dob'])): ?>
                <p class="text-xs font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['dob']) ?></p>
              <?php endif; ?>
            </div>
          </div>
          <p class="text-[11px] text-slate-500 -mt-2">DoB format: DD/MM/YYYY (required to verify 17+ for self-drive rental).</p>

          <div class="space-y-1.5">
            <label for="profile_address" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
              Address <span class="text-red-600">*</span>
            </label>
            <input
              type="text"
              id="profile_address"
              name="address"
              required
              value="<?= htmlspecialchars($addressValue) ?>"
              placeholder="e.g. 221B Baker Street, London"
              class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl <?= isset($fieldErrors['address']) ? 'border-red-500 bg-red-50/40' : '' ?>"
            >
            <?php if (isset($fieldErrors['address'])): ?>
              <p class="text-xs font-semibold text-red-600"><?= htmlspecialchars($fieldErrors['address']) ?></p>
            <?php endif; ?>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="sm:col-span-2 space-y-1.5">
              <label for="profile_card_number" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                Credit Card Details <span class="text-slate-400 font-normal normal-case">(Optional)</span>
              </label>
              <input
                type="text"
                id="profile_card_number"
                name="card_number"
                maxlength="19"
                value="<?= htmlspecialchars($cardNumberValue) ?>"
                placeholder="4242 4242 4242 4242"
                class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl font-mono"
              >
            </div>
            <div class="space-y-1.5">
              <label for="profile_card_expiry" class="block text-xs font-bold uppercase tracking-wider text-slate-700">
                Expiry
              </label>
              <input
                type="text"
                id="profile_card_expiry"
                name="card_expiry"
                maxlength="5"
                value="<?= htmlspecialchars($cardExpiryValue) ?>"
                placeholder="MM/YY"
                class="enterprise-field-input w-full h-11 px-4 text-sm font-semibold rounded-xl font-mono"
              >
            </div>
          </div>

          <button
            type="submit"
            class="w-full h-12 auren-cta-btn font-extrabold text-xs sm:text-sm uppercase tracking-wider rounded-xl shadow-md hover:shadow-lg transition-all cursor-pointer"
          >
            Save Contact Info &amp; Continue →
          </button>
        </form>
      <?php endif; ?>

    </div>
  </main>

  <script>
    // [US-01a AC3] [US-04 AC3] Toggle password visibility.
  function togglePassword(inputId, btn) {
      const input = document.getElementById(inputId);
      if (!input) return;
      if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = 'Hide';
      } else {
        input.type = 'password';
        btn.textContent = 'Show';
      }
    }
  </script>
</body>
</html>
