<?php
$o = $view['overview'];
$firstName = explode(' ', $staff['full_name'])[0];
$roleDesc = $roles[$staffRole]['description'] ?? '';
?>

<!-- Welcome -->
<section data-animate="hero" class="relative overflow-hidden rounded-3xl bg-ecar-forest text-white px-7 py-9 sm:px-10 sm:py-12">
  <div class="admin-hero-glow" aria-hidden="true"></div>
  <div class="relative">
    <h2 class="font-serif text-4xl sm:text-5xl font-bold">Hello, <?= e($firstName) ?>.</h2>
    <p class="text-base text-slate-300 mt-3 max-w-2xl">
      You are signed in as <strong class="text-white"><?= e($staff['role_label']) ?></strong>.
      <?= $roleDesc !== '' ? e($roleDesc) : '' ?>
    </p>
  </div>
</section>

<!-- Staff accounts by status (Admin) -->
<?php if (staffCan($permissions, 'staff')): ?>
  <section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
    <?php foreach (['Active' => 'text-emerald-700', 'Suspended' => 'text-rose-700', 'Deactivated' => 'text-slate-600'] as $st => $cls): ?>
      <a data-animate="card" href="<?= e(adminUrl(['section' => 'staff', 'status' => $st])) ?>" class="admin-card rounded-2xl bg-white border border-black/5 p-5 shadow-sm">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-500"><?= e($st) ?> staff accounts</p>
        <p class="font-serif text-3xl font-bold mt-1 <?= $cls ?>" data-count="<?= (int)$o['staffCounts'][$st] ?>"><?= (int)$o['staffCounts'][$st] ?></p>
      </a>
    <?php endforeach; ?>
  </section>
<?php endif; ?>

<!-- Account -->
<section data-animate="card" class="rounded-2xl bg-white border border-black/5 p-5 shadow-sm">
  <h3 class="text-base font-extrabold text-slate-900 mb-3">Your account</h3>
  <dl class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-sm">
    <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Email</dt><dd class="font-semibold text-slate-900 mt-1"><?= e($staff['email']) ?></dd></div>
    <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Role</dt><dd class="font-semibold text-slate-900 mt-1"><?= e($staff['role_label']) ?></dd></div>
    <div><dt class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Status</dt><dd class="mt-1"><?= statusBadge('Active') ?></dd></div>
  </dl>
</section>
