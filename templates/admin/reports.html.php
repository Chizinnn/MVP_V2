<?php
$r = $view['report'];
$range = $view['range'];
$catLabels = ['saloon' => 'Saloon', 'estate' => 'Estate', 'mpv' => 'MPV', 'ev' => 'Electric', 'vip' => 'VIP'];
$maxCat = max(1, max(array_map('intval', array_column($r['byCategory'], 'trips')) ?: [0]));
$seatTotal = max(1, array_sum($r['bySeats']));
$rangeLabel = $range['preset'] === 'all' ? 'All time' : (shortDate($range['from']) . ' – ' . shortDate($range['to']));
$reportParams = ['section' => 'reports', 'range' => $range['preset'], 'from' => $range['preset'] === 'custom' ? $range['from'] : '', 'to' => $range['preset'] === 'custom' ? $range['to'] : ''];
$tierCounts = ['Gold' => 0, 'Silver' => 0, 'Bronze' => 0];
foreach (getLoyalCustomers($pdo) as $c) { $tierCounts[$c['tier']]++; }
?>

<!-- Range filter -->
<section data-animate="card" class="rounded-2xl bg-white border border-black/5 p-4 shadow-sm">
  <form method="GET" action="admin.php" class="flex flex-wrap items-end gap-3" id="reportRangeForm">
    <input type="hidden" name="section" value="reports">
    <div class="inline-flex p-1 rounded-xl bg-slate-100">
      <?php foreach (['7d' => '7 days', '30d' => '30 days', '90d' => 'Quarter', 'all' => 'All time', 'custom' => 'Custom'] as $val => $label): ?>
        <label class="cursor-pointer">
          <input type="radio" name="range" value="<?= e($val) ?>" class="peer sr-only js-range-radio" <?= $range['preset'] === $val ? 'checked' : '' ?>>
          <span class="block px-3.5 py-2 rounded-lg text-xs font-bold text-slate-600 peer-checked:bg-white peer-checked:text-slate-900 peer-checked:shadow-sm transition"><?= e($label) ?></span>
        </label>
      <?php endforeach; ?>
    </div>
    <div class="js-custom-range flex items-end gap-2 <?= $range['preset'] === 'custom' ? '' : 'hidden' ?>">
      <div><label class="block text-[10px] font-mono uppercase text-slate-500 mb-1">From</label><input type="date" name="from" value="<?= e($range['preset'] === 'custom' ? $range['from'] : '') ?>" class="h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 text-sm"></div>
      <div><label class="block text-[10px] font-mono uppercase text-slate-500 mb-1">To</label><input type="date" name="to" value="<?= e($range['preset'] === 'custom' ? $range['to'] : '') ?>" class="h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 text-sm"></div>
      <button type="submit" class="h-10 px-4 rounded-xl bg-ecar-ink text-white text-sm font-bold">Apply</button>
    </div>
    <p class="ml-auto text-xs font-mono text-slate-500">Period: <strong class="text-slate-800"><?= e($rangeLabel) ?></strong> · aggregated, no personal or card data</p>
  </form>
</section>

<?php if ($r['completed'] === 0 && $r['cancelled'] === 0): ?>
  <section data-animate="card" class="rounded-2xl bg-white border border-black/5 p-10 text-center shadow-sm">
    <p class="font-bold text-slate-900">No data for the selected period.</p>
    <p class="text-sm text-slate-500">Try a wider date range.</p>
  </section>
<?php else: ?>

<!-- KPI cards -->
<section class="grid grid-cols-2 xl:grid-cols-4 gap-4">
  <?php
    $kpis = [
        ['Completed trips', $r['completed'], '', 0, $r['onlineTrips'] . ' online · ' . $r['phoneTrips'] . ' phone'],
        ['Revenue (completed)', $r['revenue'], '£', 2, 'Cancelled shown separately'],
        ['Revenue per vehicle', $r['revenuePerVehicle'], '£', 2, $r['activeVehicles'] . ' active vehicles'],
        ['Fleet idle', $r['idlePercent'], '', 1, 'Vehicles with no completed trip'],
    ];
  ?>
  <?php foreach ($kpis as $i => [$label, $value, $prefix, $dec, $sub]): ?>
    <article data-animate="card" class="admin-card rounded-2xl <?= $i === 1 ? 'bg-ecar-forest text-white' : 'bg-white border border-black/5' ?> p-5 shadow-sm">
      <p class="text-xs font-bold uppercase tracking-wider <?= $i === 1 ? 'text-emerald-300' : 'text-slate-500' ?>"><?= e($label) ?></p>
      <p class="mt-2 font-serif text-3xl font-bold"><span data-count="<?= e($value) ?>" data-prefix="<?= e($prefix) ?>" data-decimals="<?= $dec ?>"><?= e($prefix . number_format($value, $dec)) ?></span><?= $i === 3 ? '<span class="text-lg opacity-60">%</span>' : '' ?></p>
      <p class="text-xs mt-1 <?= $i === 1 ? 'text-slate-300' : 'text-slate-500' ?>"><?= e($sub) ?></p>
    </article>
  <?php endforeach; ?>
</section>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
  <!-- By category -->
  <section data-animate="card" class="xl:col-span-2 rounded-2xl bg-white border border-black/5 p-6 shadow-sm">
    <div class="flex items-end justify-between mb-5">
      <div><p class="text-[11px] font-mono uppercase tracking-[0.2em] text-emerald-700 font-bold">Booking volume</p><h3 class="text-lg font-extrabold text-slate-900">Completed trips by vehicle category</h3></div>
    </div>
    <div class="space-y-4">
      <?php foreach ($r['byCategory'] as $row): ?>
        <?php $pct = round(((int)$row['trips'] / $maxCat) * 100); ?>
        <div class="grid grid-cols-12 items-center gap-3">
          <span class="col-span-3 sm:col-span-2 text-sm font-bold text-slate-700"><?= e($catLabels[$row['category']] ?? $row['category']) ?></span>
          <div class="col-span-6 sm:col-span-7 h-8 rounded-lg bg-slate-100 overflow-hidden">
            <div class="admin-hbar h-full rounded-lg bg-gradient-to-r from-ecar-greenDark to-emerald-400 flex items-center justify-end pr-2" data-bar-width="<?= max($pct, (int)$row['trips'] > 0 ? 6 : 0) ?>" style="width: <?= max($pct, (int)$row['trips'] > 0 ? 6 : 0) ?>%">
              <?php if ((int)$row['trips'] > 0): ?><span class="text-[11px] font-mono font-bold text-white"><?= (int)$row['trips'] ?></span><?php endif; ?>
            </div>
          </div>
          <span class="col-span-3 text-right text-xs font-mono font-bold text-slate-700"><?= e(money($row['revenue'])) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- 4 vs 7 seater + cancellations -->
  <section data-animate="card" class="rounded-2xl bg-white border border-black/5 p-6 shadow-sm space-y-5">
    <div><p class="text-[11px] font-mono uppercase tracking-[0.2em] text-emerald-700 font-bold">Capacity mix</p><h3 class="text-lg font-extrabold text-slate-900">4-Seater vs 7-Seater</h3></div>
    <?php $smallPct = round($r['bySeats']['4-Seater'] / $seatTotal * 100); ?>
    <div class="relative w-40 h-40 mx-auto">
      <svg viewBox="0 0 36 36" class="w-full h-full -rotate-90">
        <circle cx="18" cy="18" r="15.9155" fill="none" stroke="#E2E8F0" stroke-width="3.5"></circle>
        <circle class="admin-donut" cx="18" cy="18" r="15.9155" fill="none" stroke="#007A53" stroke-width="3.5" stroke-linecap="round" stroke-dasharray="<?= $smallPct ?> 100" data-dash="<?= $smallPct ?>"></circle>
      </svg>
      <div class="absolute inset-0 flex flex-col items-center justify-center"><span class="font-serif text-3xl font-bold text-slate-900"><?= $smallPct ?>%</span><span class="text-[10px] font-mono uppercase text-slate-500">4-seater</span></div>
    </div>
    <div class="grid grid-cols-2 gap-2 text-xs">
      <div class="rounded-xl bg-ecar-mint p-3"><span class="block font-mono uppercase text-[10px] text-emerald-800">4-Seater</span><strong class="text-lg"><?= (int)$r['bySeats']['4-Seater'] ?></strong> trips</div>
      <div class="rounded-xl bg-slate-50 p-3"><span class="block font-mono uppercase text-[10px] text-slate-500">7-8 Seater</span><strong class="text-lg"><?= (int)$r['bySeats']['7-8 Seater'] ?></strong> trips</div>
    </div>
    <div class="rounded-xl border border-rose-200 bg-rose-50/60 p-3 text-xs">
      <span class="font-mono uppercase text-[10px] text-rose-700">Cancelled (excluded from revenue)</span>
      <p class="text-sm font-bold text-rose-900"><?= (int)$r['cancelled'] ?> bookings · <?= e(money($r['cancelledValue'])) ?></p>
    </div>
  </section>
</div>

<!-- Top vehicles -->
<section data-animate="card" class="rounded-2xl bg-white border border-black/5 shadow-sm overflow-hidden">
  <div class="px-6 py-4 border-b border-slate-100"><h3 class="text-lg font-extrabold text-slate-900">Most popular vehicles</h3></div>
  <table class="w-full text-left text-sm">
    <thead class="bg-slate-50 text-[10px] font-mono uppercase tracking-wider text-slate-500"><tr><th class="px-6 py-3">#</th><th class="px-6 py-3">Vehicle</th><th class="px-6 py-3">Category</th><th class="px-6 py-3 text-right">Trips</th><th class="px-6 py-3 text-right">Revenue</th><th class="px-6 py-3 text-right">Rating</th></tr></thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($r['topVehicles'] as $i => $v): ?>
        <tr data-animate="row">
          <td class="px-6 py-3 font-mono font-bold <?= $i < 3 ? 'text-amber-600' : 'text-slate-400' ?>"><?= $i + 1 ?></td>
          <td class="px-6 py-3 font-bold text-slate-900"><?= e($v['name']) ?> <span class="font-mono text-[11px] text-slate-400"><?= e($v['registration_plate']) ?></span></td>
          <td class="px-6 py-3 text-xs"><?= e($catLabels[$v['category']] ?? $v['category']) ?></td>
          <td class="px-6 py-3 text-right font-mono"><?= (int)$v['trips'] ?></td>
          <td class="px-6 py-3 text-right font-mono font-bold"><?= e(money($v['revenue'])) ?></td>
          <td class="px-6 py-3 text-right text-xs"><?= $v['rating'] ? '<span class="text-amber-600 font-bold">★ ' . e($v['rating']) . '</span>' : '<span class="text-slate-300">—</span>' ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</section>
<?php endif; ?>

<!-- Loyal customers (US-32b) -->
<section data-animate="card" class="rounded-2xl bg-white border border-black/5 shadow-sm overflow-hidden">
  <div class="px-6 py-4 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
    <div>
      <p class="text-[11px] font-mono uppercase tracking-[0.2em] text-emerald-700 font-bold">Customer analytics · all time</p>
      <h3 class="text-lg font-extrabold text-slate-900">Loyal customers</h3>
      <p class="text-xs text-slate-500">Tiers by completed trips: Bronze 1–4 · Silver 5–9 · Gold 10+. Cancelled trips don't count.</p>
    </div>
    <div class="flex flex-wrap items-center gap-2">
      <?php foreach (['' => 'All', 'Gold' => 'Gold', 'Silver' => 'Silver', 'Bronze' => 'Bronze'] as $val => $label): ?>
        <a href="<?= e(adminUrl($reportParams + ['tier' => $val, 'sort' => $view['sort']])) ?>" class="px-3 py-1.5 rounded-full text-xs font-bold border <?= $view['tier'] === $val ? 'bg-ecar-ink text-white border-ecar-ink' : 'border-slate-200 text-slate-600 hover:border-slate-400' ?>">
          <?= e($label) ?><?= $val !== '' ? ' <span class="font-mono opacity-60">' . $tierCounts[$val] . '</span>' : '' ?>
        </a>
      <?php endforeach; ?>
      <span class="w-px h-5 bg-slate-200 mx-1"></span>
      <a href="<?= e(adminUrl($reportParams + ['tier' => $view['tier'], 'sort' => 'trips'])) ?>" class="text-xs font-bold <?= $view['sort'] === 'trips' ? 'text-emerald-700' : 'text-slate-500' ?>">Sort: Frequency</a>
      <a href="<?= e(adminUrl($reportParams + ['tier' => $view['tier'], 'sort' => 'spend'])) ?>" class="text-xs font-bold <?= $view['sort'] === 'spend' ? 'text-emerald-700' : 'text-slate-500' ?>">Spend</a>
    </div>
  </div>
  <?php if (empty($view['customers'])): ?>
    <p class="p-8 text-center text-sm text-slate-500">No customers in this tier yet.</p>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-[10px] font-mono uppercase tracking-wider text-slate-500"><tr><th class="px-6 py-3">Customer</th><th class="px-6 py-3">Tier</th><th class="px-6 py-3 text-right">Completed</th><th class="px-6 py-3 text-right">Lifetime spend</th><th class="px-6 py-3">Last trip</th><th class="px-6 py-3">Lead time</th><th class="px-6 py-3">Marketing</th><th class="px-6 py-3 text-right">VIP Priority</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($view['customers'] as $c): ?>
            <?php $eligible = in_array($c['tier'], ['Silver', 'Gold'], true); $inactive = (int)$c['days_inactive'] >= 30; ?>
            <tr data-animate="row">
              <td class="px-6 py-3"><p class="font-bold text-slate-900"><?= e($c['full_name']) ?></p><p class="text-[11px] font-mono text-slate-400">#<?= (int)$c['id'] ?> · <?= e(maskEmailAddress($c['email'])) ?></p></td>
              <td class="px-6 py-3"><?= statusBadge($c['tier']) ?></td>
              <td class="px-6 py-3 text-right font-mono font-bold"><?= (int)$c['completed'] ?></td>
              <td class="px-6 py-3 text-right font-mono"><?= e(money($c['spend'])) ?></td>
              <td class="px-6 py-3 text-xs"><?= e(shortDate($c['last_trip'])) ?><?php if ($inactive): ?><br><span class="text-[10px] font-mono font-bold text-rose-600">Inactive <?= (int)$c['days_inactive'] ?>d · churn risk</span><?php endif; ?></td>
              <td class="px-6 py-3 text-xs font-mono text-slate-500"><?= $c['lead_days'] !== null ? e($c['lead_days']) . ' days' : '—' ?></td>
              <td class="px-6 py-3 text-xs"><?= (int)$c['marketing_opt_in'] ? '<span class="text-emerald-700 font-bold">Opted in</span>' : '<span class="text-slate-400">Opted out</span>' ?></td>
              <td class="px-6 py-3 text-right">
                <?php if ($canEdit): ?>
                  <form method="POST" action="admin.php?section=reports" class="js-guarded-form inline">
                    <?= csrfField() ?><?= returnField() ?><input type="hidden" name="action" value="vip_tag"><input type="hidden" name="user_id" value="<?= (int)$c['id'] ?>">
                    <input type="hidden" name="enable" value="<?= (int)$c['vip_tag'] ? '0' : '1' ?>">
                    <button type="submit"
                            data-confirm="<?= e(((int)$c['vip_tag'] ? 'Remove the VIP Priority tag from ' : 'Apply the VIP Priority tag to ') . $c['full_name'] . ' (' . $c['tier'] . ' tier)? Call Centre staff will see it on the profile.') ?>"
                            <?= !$eligible && !(int)$c['vip_tag'] ? 'disabled title="VIP Priority is only available for Silver or Gold customers"' : '' ?>
                            class="px-3 py-1.5 rounded-lg text-xs font-bold transition disabled:opacity-40 disabled:cursor-not-allowed <?= (int)$c['vip_tag'] ? 'bg-amber-300 text-amber-950 hover:bg-amber-200' : 'border border-slate-300 text-slate-700 hover:border-amber-400' ?>">
                      <?= (int)$c['vip_tag'] ? '★ VIP' : 'Tag VIP' ?>
                    </button>
                  </form>
                <?php else: ?>
                  <?= (int)$c['vip_tag'] ? '<span class="px-2 py-1 rounded bg-amber-300 text-amber-950 text-[11px] font-bold">★ VIP</span>' : '<span class="text-slate-300 text-xs">—</span>' ?>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>
