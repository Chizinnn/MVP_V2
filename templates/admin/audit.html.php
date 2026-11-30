<?php
$f = $view['filters'];
$areaTone = [
    'staff' => 'bg-violet-50 text-violet-800 border-violet-200',
    'fleet' => 'bg-sky-50 text-sky-800 border-sky-200',
    'bookings' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
    'enquiries' => 'bg-amber-50 text-amber-900 border-amber-200',
    'reports' => 'bg-orange-50 text-orange-800 border-orange-200',
    'call_centre' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
    'security' => 'bg-rose-50 text-rose-800 border-rose-200',
    'auth' => 'bg-slate-100 text-slate-700 border-slate-200',
];
$inputCls = 'w-full h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white';
?>

<section data-animate="card" class="rounded-2xl bg-white border border-black/5 p-4 shadow-sm">
  <form method="GET" action="admin.php" class="grid grid-cols-2 md:grid-cols-12 gap-3 items-end">
    <input type="hidden" name="section" value="audit">
    <div class="col-span-2 md:col-span-4"><label class="block text-[10px] font-mono uppercase text-slate-500 mb-1">Search</label><input name="q" value="<?= e($f['q']) ?>" placeholder="Action, target or details" class="<?= $inputCls ?>"></div>
    <div class="md:col-span-2"><label class="block text-[10px] font-mono uppercase text-slate-500 mb-1">User</label>
      <select name="actor" class="js-autosubmit <?= $inputCls ?>"><option value="">Anyone</option>
        <?php foreach ($view['options']['actors'] as $a): ?><option value="<?= (int)$a['id'] ?>" <?= (string)$f['actor'] === (string)$a['id'] ? 'selected' : '' ?>><?= e($a['name']) ?></option><?php endforeach; ?></select></div>
    <div class="md:col-span-2"><label class="block text-[10px] font-mono uppercase text-slate-500 mb-1">Area</label>
      <select name="area" class="js-autosubmit <?= $inputCls ?>"><option value="">All areas</option>
        <?php foreach ($view['options']['areas'] as $area): ?><option <?= $f['area'] === $area ? 'selected' : '' ?>><?= e($area) ?></option><?php endforeach; ?></select></div>
    <div class="md:col-span-1"><label class="block text-[10px] font-mono uppercase text-slate-500 mb-1">From</label><input type="date" name="from" value="<?= e($f['from']) ?>" class="<?= $inputCls ?> px-2"></div>
    <div class="md:col-span-1"><label class="block text-[10px] font-mono uppercase text-slate-500 mb-1">To</label><input type="date" name="to" value="<?= e($f['to']) ?>" class="<?= $inputCls ?> px-2"></div>
    <div class="col-span-2 md:col-span-2 flex gap-2"><button type="submit" class="flex-1 h-10 rounded-xl bg-ecar-ink text-white text-sm font-bold">Filter</button>
      <a href="<?= e(adminUrl(['section' => 'audit'])) ?>" class="h-10 px-3 rounded-xl border border-slate-300 text-sm font-bold text-slate-600 flex items-center">Reset</a></div>
  </form>
</section>

<section data-animate="card" class="rounded-2xl bg-white border border-black/5 shadow-sm overflow-hidden">
  <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
    <h2 class="text-sm font-extrabold text-slate-900"><?= count($view['logs']) ?> record(s)<?= count($view['logs']) >= 150 ? ' · latest 150' : '' ?></h2>
    <span class="inline-flex items-center gap-1.5 text-[11px] font-mono font-bold text-slate-500"><?= svgIcon('M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z', 'w-3.5 h-3.5') ?> Read-only · cannot be edited or deleted</span>
  </div>
  <?php if (empty($view['logs'])): ?>
    <p class="p-10 text-center text-sm text-slate-500">No audit records match these filters.</p>
  <?php else: ?>
    <ul class="divide-y divide-slate-100">
      <?php foreach ($view['logs'] as $log): ?>
        <li data-animate="row">
          <button type="button" class="js-audit-toggle w-full text-left px-5 py-3.5 grid grid-cols-12 gap-3 items-center hover:bg-slate-50 transition" aria-expanded="false">
            <span class="col-span-12 md:col-span-2 text-[11px] font-mono text-slate-500"><?= e(shortDateTime($log['created_at'])) ?></span>
            <span class="col-span-6 md:col-span-3 flex items-center gap-2 min-w-0">
              <span class="w-7 h-7 rounded-full bg-ecar-forest text-white text-[10px] font-extrabold flex items-center justify-center shrink-0"><?= e(initials($log['actor_name'])) ?></span>
              <span class="min-w-0"><span class="block text-sm font-bold text-slate-900 truncate"><?= e($log['actor_name']) ?></span><span class="block text-[10px] font-mono uppercase text-slate-400"><?= e($roles[$log['actor_role']]['label'] ?? $log['actor_role']) ?></span></span>
            </span>
            <span class="col-span-6 md:col-span-3 text-sm font-semibold text-slate-800"><?= e($log['action']) ?></span>
            <span class="col-span-6 md:col-span-2"><span class="px-2 py-0.5 rounded-full border text-[10px] font-mono font-bold <?= $areaTone[$log['area']] ?? 'bg-slate-100 text-slate-700 border-slate-200' ?>"><?= e($log['area']) ?></span></span>
            <span class="col-span-6 md:col-span-2 text-xs font-mono text-slate-600 truncate text-right"><?= e($log['target_id']) ?> <span class="text-slate-300">▾</span></span>
          </button>
          <div class="js-audit-detail hidden px-5 pb-4">
            <dl class="rounded-xl bg-slate-50 border border-slate-200 p-4 grid grid-cols-1 sm:grid-cols-4 gap-3 text-xs">
              <div><dt class="font-mono uppercase text-[10px] text-slate-400">Record ID</dt><dd class="font-mono">#<?= (int)$log['id'] ?></dd></div>
              <div><dt class="font-mono uppercase text-[10px] text-slate-400">Target</dt><dd class="font-mono"><?= e($log['target_type'] . ' · ' . $log['target_id']) ?></dd></div>
              <div><dt class="font-mono uppercase text-[10px] text-slate-400">IP address</dt><dd class="font-mono"><?= e($log['ip_address'] ?: '—') ?></dd></div>
              <div><dt class="font-mono uppercase text-[10px] text-slate-400">Actor user ID</dt><dd class="font-mono"><?= e($log['actor_user_id'] ?? 'System') ?></dd></div>
              <div class="sm:col-span-4"><dt class="font-mono uppercase text-[10px] text-slate-400">Details</dt><dd class="text-slate-700"><?= e($log['details'] ?: '—') ?></dd></div>
            </dl>
          </div>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</section>
