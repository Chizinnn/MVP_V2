<?php
$s = $view['stats'];
$maxTrips = max(1, max(array_column($s['trend'], 'trips')));
$firstName = explode(' ', $staff['full_name'])[0];
$kpis = [
    ['label' => 'Upcoming bookings', 'value' => (int)$s['bookings']['upcoming'], 'sub' => (int)$s['bookings']['today'] . ' pick-ups today', 'tone' => 'emerald', 'icon' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z'],
    ['label' => 'Revenue · last 30 days', 'value' => (float)$s['bookings']['revenue30'], 'prefix' => '£', 'decimals' => 2, 'sub' => (int)$s['bookings']['completed30'] . ' completed trips', 'tone' => 'ink', 'icon' => 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1'],
    ['label' => 'Open enquiries', 'value' => (int)$s['enquiries']['open_total'], 'sub' => (int)$s['enquiries']['overdue'] . ' over 24h SLA · ' . (int)$s['enquiries']['high'] . ' high', 'tone' => $s['enquiries']['overdue'] > 0 ? 'rose' : 'amber', 'icon' => 'M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z'],
    ['label' => 'Fleet available', 'value' => (int)$s['fleet']['available'], 'suffix' => ' / ' . (int)$s['fleet']['total'], 'sub' => (int)$s['fleet']['maintenance'] . ' in maintenance · ' . (int)$s['fleet']['mot_due'] . ' MOT due', 'tone' => 'sky', 'icon' => 'M8 7h8m-8 4h8m-6 8l-2 2m8-2l2 2M6 3h12a2 2 0 012 2v10a2 2 0 01-2 2H6a2 2 0 01-2-2V5a2 2 0 012-2z'],
];
$toneClasses = [
    'emerald' => 'bg-emerald-50 text-emerald-700',
    'ink' => 'bg-slate-900 text-emerald-300',
    'amber' => 'bg-amber-50 text-amber-700',
    'rose' => 'bg-rose-50 text-rose-700',
    'sky' => 'bg-sky-50 text-sky-700',
];
?>

<!-- Welcome hero -->
<section data-animate="hero" class="relative overflow-hidden rounded-3xl bg-ecar-forest text-white p-6 sm:p-8">
  <div class="admin-hero-glow" aria-hidden="true"></div>
  <div class="relative flex flex-col lg:flex-row lg:items-end justify-between gap-6">
    <div>
      <p class="text-[11px] font-mono uppercase tracking-[0.24em] text-emerald-300">Good to see you</p>
      <h2 class="font-serif text-3xl sm:text-4xl font-bold mt-1" data-split>Hello, <?= e($firstName) ?>.</h2>
      <p class="text-sm text-slate-300 mt-2 max-w-xl">Here is how ECAR London is running right now. Your access is scoped to the <strong class="text-white"><?= e($staff['role_label']) ?></strong> role.</p>
    </div>
    <div class="flex flex-wrap gap-2">
      <?php foreach (['call_centre' => 'Open Call Centre Desk', 'bookings' => 'Find a booking', 'enquiries' => 'Answer enquiries', 'fleet' => 'Manage fleet', 'reports' => 'View reports', 'staff' => 'Manage staff'] as $key => $label): ?>
        <?php if (staffCan($permissions, $key)): ?>
          <a href="<?= e($key === 'call_centre' ? 'call-centre.php' : adminUrl(['section' => $key])) ?>" data-animate="chip" class="px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 border border-white/15 text-xs font-bold transition">
            <?= e($label) ?> →
          </a>
        <?php endif; ?>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- KPI cards -->
<section class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
  <?php foreach ($kpis as $k): ?>
    <article data-animate="card" class="admin-card rounded-2xl bg-white border border-black/5 p-5 shadow-sm">
      <div class="flex items-start justify-between gap-3">
        <p class="text-xs font-bold uppercase tracking-wider text-slate-500"><?= e($k['label']) ?></p>
        <span class="w-9 h-9 rounded-xl flex items-center justify-center <?= $toneClasses[$k['tone']] ?>"><?= svgIcon($k['icon'], 'w-[18px] h-[18px]') ?></span>
      </div>
      <p class="mt-3 font-serif text-3xl font-bold text-slate-900">
        <span data-count="<?= e($k['value']) ?>" data-prefix="<?= e($k['prefix'] ?? '') ?>" data-decimals="<?= (int)($k['decimals'] ?? 0) ?>"><?= e(($k['prefix'] ?? '') . number_format($k['value'], (int)($k['decimals'] ?? 0))) ?></span><span class="text-lg text-slate-400"><?= e($k['suffix'] ?? '') ?></span>
      </p>
      <p class="text-xs text-slate-500 mt-1"><?= e($k['sub']) ?></p>
    </article>
  <?php endforeach; ?>
</section>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
  <!-- Trend chart -->
  <section data-animate="card" class="xl:col-span-2 rounded-2xl bg-white border border-black/5 p-6 shadow-sm">
    <div class="flex items-end justify-between gap-4 mb-5">
      <div>
        <p class="text-[11px] font-mono uppercase tracking-[0.2em] text-emerald-700 font-bold">Last 14 days</p>
        <h3 class="text-lg font-extrabold text-slate-900">Completed trips per day</h3>
      </div>
      <span class="text-xs font-mono text-slate-500"><?= array_sum(array_column($s['trend'], 'trips')) ?> trips · <?= e(money(array_sum(array_column($s['trend'], 'revenue')))) ?></span>
    </div>
    <div class="h-48 flex items-end gap-1.5 sm:gap-2" role="img" aria-label="Bar chart of completed trips per day">
      <?php foreach ($s['trend'] as $day): ?>
        <?php $pct = $day['trips'] > 0 ? max(8, round($day['trips'] / $maxTrips * 100)) : 3; ?>
        <div class="group flex-1 h-full flex flex-col justify-end items-center gap-1.5">
          <span class="text-[10px] font-mono font-bold text-slate-500 opacity-0 group-hover:opacity-100 transition"><?= $day['trips'] ?></span>
          <div class="admin-bar w-full rounded-t-lg <?= $day['trips'] > 0 ? 'bg-gradient-to-t from-ecar-greenDark to-emerald-400' : 'bg-slate-200' ?>" data-bar-height="<?= $pct ?>" style="height: <?= $pct ?>%" title="<?= e($day['label'] . ': ' . $day['trips'] . ' trips · ' . money($day['revenue'])) ?>"></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="flex gap-1.5 sm:gap-2 mt-2">
      <?php foreach ($s['trend'] as $i => $day): ?>
        <span class="flex-1 text-center text-[9px] sm:text-[10px] font-mono text-slate-400"><?= $i % 2 === 0 ? e(substr($day['label'], 0, 6)) : '' ?></span>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- Fleet health -->
  <section data-animate="card" class="rounded-2xl bg-white border border-black/5 p-6 shadow-sm space-y-4">
    <div>
      <p class="text-[11px] font-mono uppercase tracking-[0.2em] text-emerald-700 font-bold">Fleet health</p>
      <h3 class="text-lg font-extrabold text-slate-900">Vehicles &amp; chauffeurs</h3>
    </div>
    <?php
      $fleetTotal = max(1, (int)$s['fleet']['total']);
      $rows = [
          ['Available', (int)$s['fleet']['available'], 'bg-emerald-500'],
          ['Maintenance', (int)$s['fleet']['maintenance'], 'bg-amber-400'],
          ['Deactivated', (int)$s['fleet']['deactivated'], 'bg-slate-400'],
      ];
    ?>
    <div class="space-y-3">
      <?php foreach ($rows as [$label, $count, $color]): ?>
        <div>
          <div class="flex justify-between text-xs font-semibold text-slate-600 mb-1"><span><?= e($label) ?></span><span class="font-mono"><?= $count ?></span></div>
          <div class="h-2 rounded-full bg-slate-100 overflow-hidden"><div class="admin-hbar h-full rounded-full <?= $color ?>" data-bar-width="<?= round($count / $fleetTotal * 100) ?>" style="width: <?= round($count / $fleetTotal * 100) ?>%"></div></div>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="grid grid-cols-2 gap-3 pt-2">
      <div class="rounded-xl bg-ecar-mint p-3">
        <p class="text-[10px] font-mono uppercase tracking-wider text-emerald-800">Chauffeurs ready</p>
        <p class="text-xl font-extrabold text-slate-900"><?= (int)$s['drivers']['available'] ?><span class="text-sm text-slate-500"> / <?= (int)$s['drivers']['total'] ?></span></p>
      </div>
      <div class="rounded-xl <?= $s['drivers']['tfl_due'] > 0 ? 'bg-amber-50' : 'bg-slate-50' ?> p-3">
        <p class="text-[10px] font-mono uppercase tracking-wider text-amber-800">TFL badges due</p>
        <p class="text-xl font-extrabold text-slate-900"><?= (int)$s['drivers']['tfl_due'] ?><span class="text-sm text-slate-500"> ≤30d</span></p>
      </div>
    </div>
    <?php if ((int)$s['bookings']['pending'] > 0): ?>
      <p class="text-xs font-semibold text-amber-900 bg-amber-50 border border-amber-200 rounded-xl px-3 py-2"><?= (int)$s['bookings']['pending'] ?> vehicle(s) currently on a 10-minute payment hold.</p>
    <?php endif; ?>
  </section>
</div>

<div class="grid grid-cols-1 xl:grid-cols-2 gap-6">
  <!-- Upcoming -->
  <section data-animate="card" class="rounded-2xl bg-white border border-black/5 p-6 shadow-sm">
    <div class="flex items-center justify-between mb-4">
      <h3 class="text-lg font-extrabold text-slate-900">Next pick-ups</h3>
      <?php if (staffCan($permissions, 'bookings')): ?><a href="<?= e(adminUrl(['section' => 'bookings', 'status' => 'CONFIRMED'])) ?>" class="text-xs font-bold text-emerald-700 hover:underline">All bookings →</a><?php endif; ?>
    </div>
    <?php if (empty($s['upcoming'])): ?>
      <p class="text-sm text-slate-500 bg-slate-50 rounded-xl p-4">No confirmed upcoming bookings.</p>
    <?php else: ?>
      <ul class="divide-y divide-slate-100">
        <?php foreach ($s['upcoming'] as $b): ?>
          <li data-animate="row" class="py-3 flex items-center justify-between gap-3">
            <div class="min-w-0">
              <p class="text-sm font-bold text-slate-900 truncate"><?= e($b['vehicle_type']) ?> <span class="font-mono text-xs text-slate-400"><?= e($b['ref']) ?></span></p>
              <p class="text-xs text-slate-500 truncate"><?= e($b['full_name'] ?? 'Customer') ?> · <?= e($b['pickup']) ?></p>
            </div>
            <div class="text-right shrink-0">
              <p class="text-xs font-mono font-bold text-slate-800"><?= e(shortDateTime($b['pickup_at'])) ?></p>
              <?= statusBadge($b['channel'] ?? 'ONLINE') ?>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <!-- Activity -->
  <section data-animate="card" class="rounded-2xl bg-white border border-black/5 p-6 shadow-sm">
    <div class="flex items-center justify-between mb-4">
      <h3 class="text-lg font-extrabold text-slate-900">Recent activity</h3>
      <?php if (staffCan($permissions, 'audit')): ?><a href="<?= e(adminUrl(['section' => 'audit'])) ?>" class="text-xs font-bold text-emerald-700 hover:underline">Audit log →</a><?php endif; ?>
    </div>
    <?php if (!staffCan($permissions, 'audit')): ?>
      <p class="text-sm text-slate-500 bg-slate-50 rounded-xl p-4">The full activity feed is available to System Admins.</p>
    <?php elseif (empty($s['recentAudit'])): ?>
      <p class="text-sm text-slate-500 bg-slate-50 rounded-xl p-4">No activity recorded yet.</p>
    <?php else: ?>
      <ol class="relative border-l border-slate-200 ml-2 space-y-4">
        <?php foreach ($s['recentAudit'] as $log): ?>
          <li data-animate="row" class="ml-5">
            <span class="absolute -left-[5px] mt-1.5 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-4 ring-white"></span>
            <p class="text-sm text-slate-800"><strong><?= e($log['actor_name']) ?></strong> · <?= e($log['action']) ?> <span class="font-mono text-xs text-slate-500"><?= e($log['target_id']) ?></span></p>
            <p class="text-[11px] font-mono text-slate-400"><?= e(shortDateTime($log['created_at'])) ?> · <?= e($log['area']) ?></p>
          </li>
        <?php endforeach; ?>
      </ol>
    <?php endif; ?>
  </section>
</div>
