<?php
$f = $view['filters'];
$canManageDrivers = staffCan($permissions, 'drivers', true);
$oldDriver = $oldForms['driver_create'] ?? [];
$sum = $view['summary'];
$inputCls = 'w-full h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white';
$statusTone = [
    'Available' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
    'En-route' => 'bg-sky-50 text-sky-800 border-sky-200',
    'Busy' => 'bg-amber-50 text-amber-800 border-amber-200',
    'Off-duty' => 'bg-slate-100 text-slate-700 border-slate-200',
    'Suspended' => 'bg-rose-50 text-rose-800 border-rose-200',
];
$cards = [
    ['label' => 'Drivers', 'value' => $sum['total'] ?? 0, 'sub' => 'All driver profiles', 'url' => adminUrl(['section' => 'drivers']), 'active' => $f['badge'] === '' && $f['status'] === '' && $f['vehicle'] === ''],
    ['label' => 'Available now', 'value' => $sum['available'] ?? 0, 'sub' => 'Ready for Hire with Driver', 'url' => adminUrl(['section' => 'drivers', 'status' => 'Available']), 'active' => $f['status'] === 'Available'],
    ['label' => 'No vehicle yet', 'value' => $sum['no_vehicle'] ?? 0, 'sub' => 'Waiting for a vehicle', 'url' => adminUrl(['section' => 'drivers', 'vehicle' => 'none']), 'active' => $f['vehicle'] === 'none'],
    ['label' => 'TFL badge check', 'value' => $sum['badge_attention'] ?? 0, 'sub' => 'Expired or due within 60 days', 'url' => adminUrl(['section' => 'drivers', 'badge' => 'attention']), 'active' => $f['badge'] === 'attention'],
];
?>

<?php if ($canManageDrivers): ?>
  <div class="flex flex-wrap items-center justify-between gap-3">
    <p class="text-sm text-slate-600">Driver profiles used for Hire with Driver bookings. Drivers do not sign in to the system.</p>
    <button type="button" data-modal-open="addDriverModal" class="inline-flex items-center gap-2 h-10 px-4 rounded-xl bg-ecar-green hover:bg-ecar-greenDark text-white text-sm font-bold shadow-sm">
      <?= svgIcon('M12 4v16m8-8H4', 'w-4 h-4') ?> Add driver
    </button>
  </div>
<?php endif; ?>

<section class="grid grid-cols-2 xl:grid-cols-4 gap-4">
  <?php foreach ($cards as $c): ?>
    <a data-animate="card" href="<?= e($c['url']) ?>" class="admin-card rounded-2xl bg-white border <?= $c['active'] ? 'border-emerald-500 ring-2 ring-emerald-100' : 'border-black/5' ?> p-5 shadow-sm">
      <p class="text-xs font-bold uppercase tracking-wider text-slate-500"><?= e($c['label']) ?></p>
      <p class="font-serif text-3xl font-bold text-slate-900 mt-1" data-count="<?= (int)$c['value'] ?>"><?= (int)$c['value'] ?></p>
      <p class="text-xs text-slate-500 mt-1"><?= e($c['sub']) ?></p>
    </a>
  <?php endforeach; ?>
</section>

<section data-animate="card" class="rounded-2xl bg-white border border-black/5 shadow-sm overflow-hidden">
  <div class="p-4 border-b border-slate-100">
    <form method="GET" action="admin.php" class="grid grid-cols-1 md:grid-cols-12 gap-3">
      <input type="hidden" name="section" value="drivers">
      <input type="hidden" name="badge" value="<?= e($f['badge']) ?>">
      <input type="hidden" name="vehicle" value="<?= e($f['vehicle']) ?>">
      <input type="text" name="q" value="<?= e($f['q']) ?>" placeholder="Search name, phone, TFL badge, vehicle or plate" class="md:col-span-7 <?= $inputCls ?>">
      <select name="status" class="js-autosubmit md:col-span-3 <?= $inputCls ?>">
        <option value="">All statuses</option>
        <?php foreach (array_keys($statusTone) as $st): ?><option <?= $f['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?>
      </select>
      <button type="submit" class="md:col-span-2 h-10 rounded-xl bg-ecar-ink text-white text-sm font-bold">Filter</button>
    </form>
  </div>

  <div class="overflow-x-auto">
    <table class="w-full text-left text-sm">
      <thead class="bg-slate-50 text-[10px] font-mono uppercase tracking-wider text-slate-500">
        <tr>
          <th class="px-5 py-3">Driver</th>
          <th class="px-5 py-3">Vehicle</th>
          <th class="px-5 py-3">TFL PHV badge</th>
          <th class="px-5 py-3">Experience</th>
          <th class="px-5 py-3">Status</th>
          <?php if ($canManageDrivers): ?><th class="px-5 py-3 text-right">Action</th><?php endif; ?>
        </tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($view['drivers'] as $d): ?>
          <?php
            $days = $d['badge_days_left'] === null ? null : (int)$d['badge_days_left'];
            if ($days === null) {
                $badgeNote = ['No expiry on file', 'text-amber-700'];
            } elseif ($days < 0) {
                $badgeNote = ['Expired ' . abs($days) . ' days ago', 'text-rose-700 font-bold'];
            } elseif ($days <= 60) {
                $badgeNote = ['Expires in ' . $days . ' days', 'text-amber-700 font-bold'];
            } else {
                $badgeNote = ['Valid until ' . shortDate($d['tfl_expiry']), 'text-slate-500'];
            }
          ?>
          <tr data-animate="row" class="hover:bg-slate-50">
            <td class="px-5 py-3">
              <div class="flex items-center gap-3">
                <span class="w-10 h-10 rounded-full bg-ecar-forest text-white text-xs font-extrabold flex items-center justify-center shrink-0"><?= e(initials($d['full_name'])) ?></span>
                <div class="min-w-0">
                  <p class="font-bold text-slate-900"><?= e($d['full_name']) ?></p>
                  <p class="text-xs text-slate-500"><?= e($d['phone'] ?: 'No phone') ?> · ★ <?= e(number_format((float)$d['rating'], 2)) ?></p>
                </div>
              </div>
            </td>
            <td class="px-5 py-3">
              <?php if ($canManageDrivers): ?>
                <!-- Assign or unassign vehicle: assigned -> Available, unassigned -> Off-duty -->
                <form method="POST" action="admin.php?section=drivers" class="js-guarded-form">
                  <?= csrfField() ?><?= returnField() ?>
                  <input type="hidden" name="action" value="driver_vehicle">
                  <input type="hidden" name="driver_id" value="<?= (int)$d['id'] ?>">
                  <select name="car_id" class="js-status-select w-56 h-8 px-2 rounded-lg border <?= $d['car_name'] ? 'border-slate-300 bg-white' : 'border-amber-300 bg-amber-50' ?> text-xs font-bold"
                    data-original="<?= e((string)$d['car_id']) ?>"
                    data-confirm="<?= e('Change the vehicle for ' . $d['full_name'] . '? If the vehicle already has a driver, that driver will be left without a vehicle (Off-duty).') ?>">
                    <option value="" <?= $d['car_name'] ? '' : 'selected' ?>>No vehicle (Off-duty)</option>
                    <?php foreach ($view['cars'] as $car): ?>
                      <?php $isMine = $car['id'] === (string)$d['car_id']; ?>
                      <option value="<?= e($car['id']) ?>" <?= $isMine ? 'selected' : '' ?>>
                        <?= e($car['name']) ?> · <?= e($car['registration_plate']) ?><?= !$isMine && $car['driver_name'] ? ' · replaces ' . e($car['driver_name']) : (!$car['driver_name'] ? ' · free' : '') ?>
                      </option>
                    <?php endforeach; ?>
                  </select>
                </form>
              <?php elseif ($d['car_name']): ?>
                <p class="font-semibold text-slate-900"><?= e($d['car_name']) ?></p>
                <p class="text-xs font-mono text-slate-500"><?= e($d['registration_plate']) ?></p>
              <?php else: ?>
                <span class="text-xs font-bold text-amber-700">No vehicle assigned</span>
              <?php endif; ?>
            </td>
            <td class="px-5 py-3">
              <p class="font-mono text-xs font-bold text-slate-800"><?= e($d['tfl_badge_no'] ?: '—') ?></p>
              <p class="text-xs <?= $badgeNote[1] ?>"><?= e($badgeNote[0]) ?></p>
            </td>
            <td class="px-5 py-3 text-xs text-slate-600">
              <p><?= (int)$d['experience_years'] ?> years</p>
              <p class="text-slate-500"><?= e($d['languages']) ?></p>
            </td>
            <td class="px-5 py-3">
              <span class="inline-flex px-2.5 py-1 rounded-full border text-[11px] font-bold <?= $statusTone[$d['status']] ?? 'bg-slate-100 text-slate-700 border-slate-200' ?>"><?= e($d['status']) ?></span>
            </td>
            <?php if ($canManageDrivers): ?>
              <td class="px-5 py-3 text-right">
                <?php
                  $confirmMsg = 'Delete driver ' . $d['full_name'] . '?'
                      . ($d['car_name'] ? ' The ' . $d['car_name'] . ' will have no driver.' : '')
                      . ' This cannot be undone.';
                ?>
                <form method="POST" action="admin.php?section=drivers" class="js-guarded-form inline">
                  <?= csrfField() ?><?= returnField() ?>
                  <input type="hidden" name="action" value="driver_delete">
                  <input type="hidden" name="driver_id" value="<?= (int)$d['id'] ?>">
                  <button type="submit" data-confirm="<?= e($confirmMsg) ?>" data-loading-text="Deleting…" class="h-8 px-3 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-bold">Delete</button>
                </form>
              </td>
            <?php endif; ?>
          </tr>
        <?php endforeach; ?>
        <?php if (empty($view['drivers'])): ?>
          <tr><td colspan="<?= $canManageDrivers ? 6 : 5 ?>" class="px-5 py-10 text-center text-sm text-slate-500">No drivers match these filters.</td></tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</section>

<?php if ($canManageDrivers): ?>
<!-- Add driver modal -->
<div id="addDriverModal" class="js-modal hidden fixed inset-0 z-[60] items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="addDriverTitle" <?= !empty($oldDriver) ? 'data-auto-open' : '' ?>>
  <div class="js-modal-backdrop absolute inset-0 bg-black/55 backdrop-blur-sm" data-modal-close></div>
  <div class="js-modal-panel relative w-full max-w-lg max-h-[90vh] overflow-y-auto rounded-2xl bg-white shadow-2xl">
    <div class="px-6 py-4 bg-ecar-forest text-white flex items-center justify-between rounded-t-2xl">
      <div>
        <p class="text-[10px] font-mono uppercase tracking-[0.22em] text-emerald-300">Drivers</p>
        <h2 id="addDriverTitle" class="text-lg font-serif font-bold">Add a driver</h2>
      </div>
      <button type="button" data-modal-close class="text-white/70 hover:text-white text-2xl leading-none" aria-label="Close">×</button>
    </div>
    <form method="POST" action="admin.php?section=drivers" class="js-guarded-form p-6 space-y-3">
      <?= csrfField() ?><?= returnField(adminUrl(['section' => 'drivers'])) ?>
      <input type="hidden" name="action" value="driver_create">
      <div><label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Full name *</label>
        <input name="full_name" required maxlength="100" value="<?= e($oldDriver['full_name'] ?? '') ?>" class="<?= $inputCls ?>"></div>
      <div><label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Mobile number *</label>
        <input type="tel" name="driver_phone" required value="<?= e($oldDriver['driver_phone'] ?? '') ?>" placeholder="07700 900123" class="<?= $inputCls ?>"></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">TFL PHV badge no. *</label>
          <input name="tfl_badge_no" required value="<?= e($oldDriver['tfl_badge_no'] ?? '') ?>" placeholder="TFL-PHV-88601" class="uppercase <?= $inputCls ?>"></div>
        <div><label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Badge expiry *</label>
          <input type="date" name="tfl_expiry" required min="<?= e(date('Y-m-d', strtotime($view['today'] . ' +1 day'))) ?>" value="<?= e($oldDriver['tfl_expiry'] ?? '') ?>" class="<?= $inputCls ?>"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Experience (years) *</label>
          <input type="number" name="experience_years" required min="0" max="50" step="1" value="<?= e($oldDriver['experience_years'] ?? '') ?>" placeholder="5" class="<?= $inputCls ?>"></div>
        <div><label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Languages *</label>
          <input name="languages" required maxlength="128" value="<?= e($oldDriver['languages'] ?? 'English') ?>" placeholder="English, French" class="<?= $inputCls ?>"></div>
      </div>
      <div><label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Assigned vehicle</label>
        <select name="car_id" class="<?= $inputCls ?>">
          <option value="">Assign later (driver is Off-duty)</option>
          <?php foreach ($view['cars'] as $car): ?>
            <option value="<?= e($car['id']) ?>" <?= ($oldDriver['car_id'] ?? '') === $car['id'] ? 'selected' : '' ?>><?= e($car['name']) ?> · <?= e($car['registration_plate']) ?><?= $car['driver_name'] ? ' · replaces ' . e($car['driver_name']) : ' · free' ?></option>
          <?php endforeach; ?>
        </select>
        <p class="text-[11px] text-slate-500 mt-1">With a vehicle the driver is <strong>Available</strong>; without one they are <strong>Off-duty</strong>. Choosing a vehicle that already has a driver leaves that driver without a vehicle (Off-duty).</p>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-700 hover:bg-slate-50">Cancel</button>
        <button type="submit" data-loading-text="Adding…" class="px-5 py-2.5 rounded-xl bg-ecar-green hover:bg-ecar-greenDark text-white text-sm font-bold">Add driver</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
