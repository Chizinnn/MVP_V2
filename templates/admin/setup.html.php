<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Back Office setup — ECAR</title>
  <link rel="icon" type="image/svg+xml" href="assets/images/ecar-favicon.svg">
  <script src="https://cdn.tailwindcss.com"></script>
  <link href="https://fonts.googleapis.com/css2?family=DM+Mono:wght@400;500&family=Manrope:wght@400;600;700;800&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/CSS/style.css?v=2">
</head>
<body class="min-h-screen bg-[#0F2A22] text-white flex items-center justify-center p-6 font-['Manrope',sans-serif]">
  <main class="w-full max-w-xl rounded-3xl bg-white/5 border border-white/10 p-8 space-y-5" data-setup-card>
    <span class="brand-mark border-white/80"><span class="font-bold">E</span></span>
    <div>
      <p class="text-[11px] font-mono uppercase tracking-[0.24em] text-emerald-300">Back Office · One-time setup</p>
      <h1 class="font-['Playfair_Display',serif] text-3xl font-bold mt-1">Import the staff database first</h1>
    </div>
    <p class="text-sm text-slate-300">The Admin &amp; Staff portal needs the extra tables for roles, audit log, enquiries and fleet records. Import this file into the <code class="font-mono text-emerald-300">ecar_mvp</code> database, then reload this page:</p>
    <ol class="space-y-2 text-sm text-slate-200 list-decimal list-inside">
      <li>Open <strong>phpMyAdmin</strong> → select <code class="font-mono">ecar_mvp</code> → <strong>Import</strong></li>
      <li>Choose <code class="font-mono text-emerald-300">database/ecar_admin_staff.sql</code> and click <strong>Import</strong></li>
    </ol>
    <pre class="rounded-xl bg-black/40 border border-white/10 p-4 text-xs font-mono text-emerald-200 overflow-x-auto">mysql -u root ecar_mvp &lt; database/ecar_admin_staff.sql</pre>
    <p class="text-xs text-slate-400">The import is additive and safe to run again — existing customers and bookings are kept. Demo admin: <strong>admin@ecar.co.uk / password123</strong>.</p>
    <div class="flex gap-2">
      <a href="admin.php" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-sm font-bold">I've imported it — reload</a>
      <a href="login.php?action=logout&amp;redirect=hero-ev.php" class="px-5 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-sm font-bold">Sign out</a>
    </div>
  </main>
  <script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"></script>
  <script>
    if (window.gsap && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
      gsap.from('[data-setup-card] > *', { y: 18, opacity: 0, duration: 0.6, stagger: 0.07, ease: 'power3.out' });
    }
  </script>
</body>
</html>
