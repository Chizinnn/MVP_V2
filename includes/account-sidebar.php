<?php
/**
 * Shared full-height left sidebar for My Profile and My Bookings pages
 * Expects $activeTab = 'profile' | 'bookings'
 */
$sidebarUser = $_SESSION['user'] ?? null;
$sidebarName = $sidebarUser['full_name'] ?? 'Guest';
$activeTab = $activeTab ?? 'profile';
?>
<aside class="w-full lg:w-72 xl:w-80 shrink-0 bg-[#0F2A22] text-white p-6 sm:p-8 lg:min-h-screen flex flex-col justify-between gap-8">
  <div class="space-y-6">
    <div>
      <a href="hero-ev.php" class="inline-flex items-center gap-1.5 text-sm font-bold uppercase tracking-wider text-emerald-300 hover:text-white mb-4 transition">
        <span>←</span>
        <span>Back to Home</span>
      </a>
      <h1 class="text-3xl sm:text-4xl font-extrabold font-serif text-white tracking-tight leading-tight">
        Hello, <?= htmlspecialchars($sidebarName) ?>!
      </h1>
    </div>

    <div class="border-t border-white/15 pt-5 space-y-2">
      <a
        href="my-profile.php"
        class="flex items-center gap-3 px-4 py-3.5 text-base rounded-xl transition <?= $activeTab === 'profile' ? 'bg-[#007A53] text-white font-bold shadow-sm' : 'text-slate-200 hover:bg-white/10 hover:text-white font-medium' ?>"
      >
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
        </svg>
        <span>My Profile</span>
      </a>

      <a
        href="activities.php"
        class="flex items-center gap-3 px-4 py-3.5 text-base rounded-xl transition <?= $activeTab === 'bookings' ? 'bg-[#007A53] text-white font-bold shadow-sm' : 'text-slate-200 hover:bg-white/10 hover:text-white font-medium' ?>"
      >
        <svg class="w-5 h-5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
        </svg>
        <span>My Bookings</span>
      </a>
    </div>
  </div>

  <?php if (!empty($sidebarUser)): ?>
    <div class="border-t border-white/15 pt-4 hidden lg:block">
      <a
        href="login.php?action=logout&redirect=hero-ev.php"
        class="flex items-center gap-3 px-4 py-3 text-sm font-semibold text-rose-300 hover:text-white hover:bg-white/10 rounded-xl transition"
      >
        <span>Sign Out</span>
        <span>→</span>
      </a>
    </div>
  <?php endif; ?>
</aside>
