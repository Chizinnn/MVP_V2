<?php
$o = $view['overview'];
$firstName = explode(' ', $staff['full_name'])[0];
$roleDesc = $roles[$staffRole]['description'] ?? '';
$tools = [];
if (staffCan($permissions, 'call_centre')) {
    $tools[] = ['url' => 'call-centre.php', 'label' => 'Call Centre Desk', 'desc' => 'Search a caller, verify name + date of birth, quick-register new callers and create phone bookings (Pay at Pickup).', 'stories' => 'US-12a · US-24a · US-24b · US-12b', 'icon' => $allSections['call_centre']['icon']];
}
if (staffCan($permissions, 'drivers')) {
    $tools[] = ['url' => adminUrl(['section' => 'drivers']), 'label' => 'Drivers', 'desc' => 'Add and remove drivers, and see each driver\'s vehicle, TFL PHV badge expiry and status.', 'stories' => 'Driver profiles', 'icon' => $allSections['drivers']['icon']];
}
if (staffCan($permissions, 'staff')) {
    $tools[] = ['url' => adminUrl(['section' => 'staff']), 'label' => 'Staff Management', 'desc' => 'View staff accounts, create new staff, assign roles and activate, suspend or deactivate accounts.', 'stories' => 'US-36', 'icon' => $allSections['staff']['icon']];
}
?>

<!-- Welcome -->
<section data-animate="hero" class="relative overflow-hidden rounded-3xl bg-ecar-forest text-white p-6 sm:p-8">
  <div class="admin-hero-glow" aria-hidden="true"></div>
  <div class="relative">
    <p class="text-[11px] font-mono uppercase tracking-[0.24em] text-emerald-300">ECAR Staff Portal</p>
    <h2 class="font-serif text-3xl sm:text-4xl font-bold mt-1">Hello, <?= e($firstName) ?>.</h2>
    <p class="text-sm text-slate-300 mt-2 max-w-xl">
      You are signed in as <strong class="text-white"><?= e($staff['role_label']) ?></strong>.
      <?= $roleDesc !== '' ? e($roleDesc) : '' ?>
    </p>
  </div>
</section>

<!-- Tools for this role (US-36 AC4) -->
<section class="space-y-3">
  <h3 class="text-lg font-extrabold text-slate-900">Your tools</h3>
  <?php if (empty($tools)): ?>
    <div data-animate="card" class="rounded-2xl bg-white border border-black/5 p-6 shadow-sm flex items-start gap-4">
      <span class="w-11 h-11 rounded-xl bg-slate-100 text-slate-500 flex items-center justify-center shrink-0"><?= svgIcon('M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z') ?></span>
      <div>
        <p class="font-bold text-slate-900">No staff functions are assigned to the <?= e($staff['role_label']) ?> role in this release.</p>
        <p class="text-sm text-slate-500 mt-1">Your account is active. Ask a System Admin if you need access to the Call Centre Desk or Staff Management.</p>
      </div>
    </div>
  <?php else: ?>
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
      <?php foreach ($tools as $t): ?>
        <a data-animate="card" href="<?= e($t['url']) ?>" class="admin-card group rounded-2xl bg-white border border-black/5 p-6 shadow-sm flex items-start gap-4 hover:border-emerald-300 transition">
          <span class="w-11 h-11 rounded-xl bg-emerald-50 text-emerald-700 flex items-center justify-center shrink-0 group-hover:bg-ecar-green group-hover:text-white transition"><?= svgIcon($t['icon']) ?></span>
          <div class="min-w-0">
            <p class="font-extrabold text-slate-900"><?= e($t['label']) ?> <span class="text-emerald-700">→</span></p>
            <p class="text-sm text-slate-600 mt-1"><?= e($t['desc']) ?></p>
            <p class="text-[11px] font-mono text-slate-400 mt-2"><?= e($t['stories']) ?></p>
          </div>
        </a>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>
</section>

<!-- Quick numbers -->
<section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
  <?php if (staffCan($permissions, 'staff')): ?>
    <?php foreach (['Active' => 'text-emerald-700', 'Suspended' => 'text-rose-700', 'Deactivated' => 'text-slate-600'] as $st => $cls): ?>
      <a data-animate="card" href="<?= e(adminUrl(['section' => 'staff', 'status' => $st])) ?>" class="admin-card rounded-2xl bg-white border border-black/5 p-5 shadow-sm">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-500"><?= e($st) ?> staff accounts</p>
        <p class="font-serif text-3xl font-bold mt-1 <?= $cls ?>" data-count="<?= (int)$o['staffCounts'][$st] ?>"><?= (int)$o['staffCounts'][$st] ?></p>
      </a>
    <?php endforeach; ?>
  <?php endif; ?>
  <?php if (staffCan($permissions, 'call_centre')): ?>
    <div data-animate="card" class="admin-card rounded-2xl bg-white border border-black/5 p-5 shadow-sm">
      <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Callers verified by you today</p>
      <p class="font-serif text-3xl font-bold mt-1 text-slate-900" data-count="<?= (int)$o['myVerificationsToday'] ?>"><?= (int)$o['myVerificationsToday'] ?></p>
    </div>
    <div data-animate="card" class="admin-card rounded-2xl bg-white border border-black/5 p-5 shadow-sm">
      <p class="text-xs font-bold uppercase tracking-wider text-slate-500">Phone bookings by you today</p>
      <p class="font-serif text-3xl font-bold mt-1 text-slate-900" data-count="<?= (int)$o['myBookings']['today'] ?>"><?= (int)$o['myBookings']['today'] ?></p>
      <p class="text-xs text-slate-500 mt-1"><?= (int)$o['myBookings']['total'] ?> in total</p>
    </div>
  <?php endif; ?>
</section>

<!-- Account -->
<section data-animate="card" class="rounded-2xl bg-white border border-black/5 p-6 shadow-sm">
  <h3 class="text-lg font-extrabold text-slate-900 mb-4">Your account</h3>
  <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
    <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Email</dt><dd class="font-semibold text-slate-900 mt-1"><?= e($staff['email']) ?></dd></div>
    <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Role</dt><dd class="font-semibold text-slate-900 mt-1"><?= e($staff['role_label']) ?></dd></div>
    <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Status</dt><dd class="mt-1"><?= statusBadge('Active') ?></dd></div>
  </dl>
</section>
