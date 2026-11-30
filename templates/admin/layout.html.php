<?php
require_once __DIR__ . '/_helpers.php';
$current = $allSections[$section];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($current['label']) ?> — ECAR Back Office</title>
  <meta name="csrf-token" content="<?= e($csrfToken) ?>">
  <link rel="icon" type="image/svg+xml" href="assets/images/ecar-favicon.svg">

  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          colors: {
            ecar: { green: '#007A53', greenDark: '#00583B', mint: '#EDF7F0', forest: '#0F2A22', ink: '#101513', paper: '#F4F1EA', champagne: '#C9B995' }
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
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Manrope:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/CSS/style.css?v=2">
  <link rel="stylesheet" href="assets/CSS/admin.css?v=3">
</head>
<body class="bg-ecar-paper text-ecar-ink font-sans antialiased min-h-screen">

<div class="flex min-h-screen">

  <!-- ===================== SIDEBAR ===================== -->
  <!-- Sidebar luôn hiển thị; màn hình hẹp (< md) thu gọn chỉ còn icon. Menu cuộn được khi dài. -->
  <aside id="adminSidebar" class="admin-sidebar sticky top-0 left-0 z-40 h-screen w-20 md:w-72 shrink-0 bg-ecar-forest text-white flex flex-col">
    <div class="px-3 md:px-6 pt-6 pb-5 border-b border-white/10 shrink-0">
      <a href="hero-ev.php" class="flex items-center justify-center md:justify-start gap-3 group" title="ECAR Back Office">
        <span class="brand-mark border-white/80 group-hover:border-emerald-400 transition-colors"><span class="font-bold">E</span></span>
        <span class="hidden md:block">
          <span class="block text-sm font-black tracking-[0.28em]">ECAR</span>
          <span class="block text-[10px] font-mono uppercase tracking-[0.22em] text-emerald-300/90">Back Office</span>
        </span>
      </a>
    </div>

    <nav class="flex-1 min-h-0 overflow-y-auto overscroll-contain px-2 md:px-3 py-5 space-y-1" aria-label="Back office">
      <p class="hidden md:block px-3 pb-2 text-[10px] font-mono uppercase tracking-[0.22em] text-white/40">Workspace</p>
      <?php foreach ($navSections as $key => $meta): ?>
        <?php $isActive = $key === $section; ?>
        <a href="<?= e($key === 'call_centre' ? 'call-centre.php' : adminUrl(['section' => $key])) ?>"
           title="<?= e($meta['label']) ?>"
           <?= $isActive ? 'aria-current="page"' : '' ?>
           class="admin-nav-link group relative flex items-center justify-center md:justify-start gap-3 px-2 md:px-3 py-2.5 rounded-xl text-sm transition <?= $isActive ? 'is-active bg-white/10 text-white font-bold' : 'text-slate-300 hover:text-white hover:bg-white/5 font-medium' ?>">
          <?php if ($isActive): ?><span class="admin-nav-indicator absolute left-0 top-2 bottom-2 w-1 rounded-r-full bg-emerald-400"></span><?php endif; ?>
          <span class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 <?= $isActive ? 'bg-emerald-500/20 text-emerald-300' : 'bg-white/5 text-slate-400 group-hover:text-emerald-300' ?>">
            <?= svgIcon($meta['icon'], 'w-[18px] h-[18px]') ?>
          </span>
          <span class="hidden md:block min-w-0">
            <span class="block leading-tight"><?= e($meta['label']) ?></span>
            <span class="block text-[11px] font-normal text-white/40 truncate"><?= e($meta['hint']) ?></span>
          </span>
          <?php if (empty($permissions[$key])): ?>
            <span class="hidden md:inline ml-auto text-[9px] font-mono uppercase tracking-wider text-white/40 border border-white/15 rounded px-1.5 py-0.5">View</span>
          <?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>

    <div class="px-2 md:px-4 py-4 border-t border-white/10 shrink-0">
      <div class="flex items-center justify-center md:justify-start gap-3 md:p-2.5 rounded-xl md:bg-white/5" title="<?= e($staff['full_name'] . ' · ' . $staff['role_label']) ?>">
        <span class="w-10 h-10 rounded-full bg-emerald-600 flex items-center justify-center text-sm font-extrabold shrink-0"><?= e(initials($staff['full_name'])) ?></span>
        <span class="hidden md:block min-w-0">
          <span class="block text-sm font-bold truncate"><?= e($staff['full_name']) ?></span>
          <span class="block text-[11px] font-mono uppercase tracking-wider text-emerald-300"><?= e($staff['role_label']) ?></span>
        </span>
      </div>
      <div class="grid grid-cols-1 md:grid-cols-2 gap-2 mt-3 text-xs font-bold">
        <a href="hero-ev.php" title="Portal" class="text-center px-2 md:px-3 py-2 rounded-lg bg-white/10 hover:bg-white/20 transition">Portal<span class="hidden md:inline"> ↗</span></a>
        <a href="login.php?action=logout&amp;redirect=hero-ev.php" title="Sign out" class="text-center px-2 md:px-3 py-2 rounded-lg bg-rose-500/15 hover:bg-rose-500/25 text-rose-200 transition"><span class="md:hidden">Exit</span><span class="hidden md:inline">Sign out</span></a>
      </div>
    </div>
  </aside>

  <!-- ===================== MAIN ===================== -->
  <div class="flex-1 min-w-0 flex flex-col">
    <header class="admin-topbar sticky top-0 z-20 bg-ecar-paper/85 backdrop-blur-md border-b border-black/5">
      <div class="px-5 sm:px-8 h-16 flex items-center justify-between gap-4">
        <div class="flex items-center gap-3 min-w-0">
          <div class="min-w-0">
            <p class="text-[10px] font-mono uppercase tracking-[0.22em] text-emerald-700 font-bold">Back Office · <?= e($staff['role_label']) ?></p>
            <h1 class="admin-page-title font-serif text-xl sm:text-2xl font-bold text-ecar-ink truncate"><?= e($current['label']) ?></h1>
          </div>
        </div>
        <div class="flex items-center gap-2 shrink-0">
          <?php if (!$canEdit): ?>
            <span class="hidden sm:inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-300 bg-white text-[11px] font-mono font-bold text-slate-600">READ-ONLY ACCESS</span>
          <?php endif; ?>
          <span class="hidden md:inline text-xs font-mono text-slate-500" data-live-clock></span>
        </div>
      </div>
    </header>

    <!-- Toasts / flash messages -->
    <div id="toastStack" class="fixed top-20 right-4 sm:right-6 z-50 w-[min(420px,calc(100vw-2rem))] space-y-3 pointer-events-none">
      <?php foreach ($flashes as $flash): ?>
        <?php
          $tone = [
            'success' => ['bg-white border-emerald-300', 'bg-emerald-600', 'M5 13l4 4L19 7'],
            'error' => ['bg-white border-rose-300', 'bg-rose-600', 'M6 18L18 6M6 6l12 12'],
            'warning' => ['bg-white border-amber-300', 'bg-amber-500', 'M12 9v4m0 4h.01'],
            'info' => ['bg-white border-sky-300', 'bg-sky-600', 'M13 16h-1v-4h-1m1-4h.01'],
          ][$flash['type']] ?? ['bg-white border-slate-300', 'bg-slate-700', 'M13 16h-1v-4h-1m1-4h.01'];
        ?>
        <div class="js-toast relative overflow-hidden pointer-events-auto rounded-2xl border shadow-xl p-4 flex items-start gap-3 <?= $tone[0] ?>" role="status">
          <span class="w-8 h-8 rounded-full text-white flex items-center justify-center shrink-0 <?= $tone[1] ?>"><?= svgIcon($tone[2], 'w-4 h-4') ?></span>
          <div class="min-w-0 flex-1">
            <p class="text-sm font-extrabold text-slate-900"><?= e($flash['title']) ?></p>
            <?php if (!empty($flash['message'])): ?>
              <p class="text-xs text-slate-600 mt-0.5 break-words select-all"><?= e($flash['message']) ?></p>
            <?php endif; ?>
          </div>
          <button type="button" class="js-toast-close text-slate-400 hover:text-slate-700 text-lg leading-none" aria-label="Dismiss">×</button>
          <span class="js-toast-bar absolute left-4 right-4 bottom-1.5 h-0.5 rounded-full <?= $tone[1] ?> opacity-40 origin-left"></span>
        </div>
      <?php endforeach; ?>
    </div>

    <main class="flex-1 px-5 sm:px-8 py-7 space-y-6">
      <?php include __DIR__ . '/' . $section . '.html.php'; ?>
    </main>

    <footer class="px-5 sm:px-8 py-5 text-[11px] font-mono text-slate-400 border-t border-black/5">
      ECAR Back Office · Actions are recorded in the audit log · Signed in as <?= e($staff['email']) ?>
    </footer>
  </div>
</div>

<!-- Reusable confirm modal (US-32b AC3, US-36 status changes) -->
<div id="confirmModal" class="hidden fixed inset-0 z-[60] items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="confirmTitle">
  <div class="js-modal-backdrop absolute inset-0 bg-black/55 backdrop-blur-sm"></div>
  <div class="js-modal-panel relative w-full max-w-md rounded-2xl bg-white shadow-2xl p-6 space-y-4">
    <div class="flex items-start gap-3">
      <span class="w-10 h-10 rounded-full bg-amber-100 text-amber-700 flex items-center justify-center shrink-0"><?= svgIcon('M12 9v4m0 4h.01M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z') ?></span>
      <div>
        <h2 id="confirmTitle" class="text-lg font-extrabold text-slate-900">Please confirm</h2>
        <p id="confirmMessage" class="text-sm text-slate-600 mt-1"></p>
      </div>
    </div>
    <div class="flex justify-end gap-2 pt-2">
      <button type="button" class="js-confirm-cancel px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-700 hover:bg-slate-50">Back</button>
      <button type="button" class="js-confirm-ok px-5 py-2.5 rounded-xl bg-ecar-green hover:bg-ecar-greenDark text-white text-sm font-bold">Confirm</button>
    </div>
  </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"></script>
<script src="assets/JS/admin.js?v=3"></script>
</body>
</html>
