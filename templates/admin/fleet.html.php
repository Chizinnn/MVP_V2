<?php
$tab = $view['tab'];
$f = $view['filters'];
$today = $view['today'];
$oldVehicle = $oldForms['vehicle_create'] ?? [];
$oldDriver = $oldForms['driver_create'] ?? [];
$categories = ['saloon' => 'Saloon', 'estate' => 'Estate', 'mpv' => 'MPV', 'ev' => 'Electric EV', 'vip' => 'VIP'];
$serviceLabels = ['self_drive' => 'Self-Drive', 'chauffeur' => 'Chauffeur', 'both' => 'Both'];
$vehCounts = ['Available' => 0, 'Maintenance' => 0, 'Deactivated' => 0];
foreach ($view['vehicles'] as $v) { $vehCounts[$v['status']] = ($vehCounts[$v['status']] ?? 0) + 1; }
$inputCls = 'w-full h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white';
$labelCls = 'block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1';
?>

<!-- Tabs -->
<div class="flex flex-wrap items-center justify-between gap-3" data-animate="card">
  <div class="admin-tabs relative inline-flex p-1 rounded-2xl bg-white border border-black/5 shadow-sm">
    <span class="admin-tab-indicator absolute top-1 bottom-1 rounded-xl bg-ecar-ink" aria-hidden="true"></span>
    <a href="<?= e(adminUrl(['section' => 'fleet', 'tab' => 'vehicles'])) ?>" class="admin-tab relative z-10 px-5 py-2.5 rounded-xl text-sm font-bold <?= $tab === 'vehicles' ? 'is-active text-white' : 'text-slate-600' ?>">Vehicles <span class="font-mono text-xs opacity-70"><?= count($view['vehicles']) ?></span></a>
    <a href="<?= e(adminUrl(['section' => 'fleet', 'tab' => 'drivers'])) ?>" class="admin-tab relative z-10 px-5 py-2.5 rounded-xl text-sm font-bold <?= $tab === 'drivers' ? 'is-active text-white' : 'text-slate-600' ?>">Drivers <span class="font-mono text-xs opacity-70"><?= count($view['drivers']) ?></span></a>
  </div>
  <?php if ($canEdit): ?>
    <button type="button" data-modal-open="<?= $tab === 'vehicles' ? 'modalAddVehicle' : 'modalAddDriver' ?>" class="px-5 py-2.5 rounded-xl bg-ecar-green hover:bg-ecar-greenDark text-white text-sm font-bold shadow-sm">
      + Add <?= $tab === 'vehicles' ? 'vehicle' : 'driver' ?>
    </button>
  <?php endif; ?>
</div>

<?php if ($tab === 'vehicles'): ?>
  <section data-animate="card" class="rounded-2xl bg-white border border-black/5 p-4 shadow-sm">
    <form method="GET" action="admin.php" class="grid grid-cols-1 md:grid-cols-12 gap-3">
      <input type="hidden" name="section" value="fleet"><input type="hidden" name="tab" value="vehicles">
      <input type="text" name="q" value="<?= e($f['q']) ?>" placeholder="Search name or registration plate" class="md:col-span-6 <?= $inputCls ?>">
      <select name="status" class="js-autosubmit md:col-span-2 <?= $inputCls ?>">
        <option value="">All statuses</option>
        <?php foreach (array_keys($vehCounts) as $st): ?><option <?= $f['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option><?php endforeach; ?>
      </select>
      <select name="category" class="js-autosubmit md:col-span-2 <?= $inputCls ?>">
        <option value="">All categories</option>
        <?php foreach ($categories as $val => $label): ?><option value="<?= e($val) ?>" <?= $f['category'] === $val ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
      <button type="submit" class="md:col-span-2 h-10 rounded-xl bg-ecar-ink text-white text-sm font-bold">Filter</button>
    </form>
  </section>

  <section data-animate="card" class="rounded-2xl bg-white border border-black/5 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-[10px] font-mono uppercase tracking-wider text-slate-500">
          <tr><th class="px-5 py-3">Vehicle</th><th class="px-5 py-3">Plate</th><th class="px-5 py-3">Service</th><th class="px-5 py-3">Seats</th><th class="px-5 py-3">Rate /hr</th><th class="px-5 py-3">MOT</th><th class="px-5 py-3">Chauffeur</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($view['vehicles'] as $v): ?>
            <?php $editing = $view['editCar'] === $v['id']; ?>
            <tr data-animate="row" class="<?= $editing ? 'bg-ecar-mint/70' : 'hover:bg-slate-50' ?>">
              <td class="px-5 py-3">
                <div class="flex items-center gap-3">
                  <img src="<?= e($v['image_url']) ?>" alt="" class="w-14 h-10 rounded-lg object-cover bg-slate-100" loading="lazy">
                  <div><p class="font-bold text-slate-900"><?= e($v['name']) ?></p><p class="text-[11px] font-mono text-slate-400"><?= e($categories[$v['category']] ?? $v['category']) ?> · <?= e($v['colour']) ?></p></div>
                </div>
              </td>
              <td class="px-5 py-3"><span class="font-mono text-xs font-bold px-2 py-1 rounded bg-amber-300 text-slate-900 tracking-wider"><?= e($v['registration_plate']) ?></span></td>
              <td class="px-5 py-3 text-xs font-semibold text-slate-700"><?= e($serviceLabels[$v['service_type']] ?? $v['service_type']) ?></td>
              <td class="px-5 py-3 font-mono text-xs"><?= (int)$v['seats'] ?></td>
              <td class="px-5 py-3 font-mono text-xs text-slate-700 whitespace-nowrap"><?= e(money($v['gross_price'])) ?><?= $v['service_type'] !== 'self_drive' ? ' · <span class="text-slate-400">C ' . e(money($v['chauffeur_price'])) . '</span>' : '' ?></td>
              <td class="px-5 py-3"><?= expiryBadge($v['mot_expiry'], $v['mot_days_left']) ?></td>
              <td class="px-5 py-3 text-xs"><?= $v['driver_name'] ? e($v['driver_name']) . '<br><span class="text-slate-400">' . e($v['driver_status']) . '</span>' : '<span class="text-slate-400">—</span>' ?></td>
              <td class="px-5 py-3">
                <?php if ($canEdit): ?>
                  <form method="POST" action="admin.php?section=fleet" class="js-guarded-form flex items-center gap-1.5">
                    <?= csrfField() ?><?= returnField() ?><input type="hidden" name="action" value="vehicle_status"><input type="hidden" name="car_id" value="<?= e($v['id']) ?>">
                    <select name="status" class="js-status-select h-8 px-2 rounded-lg border border-slate-300 bg-white text-xs font-bold" data-original="<?= e($v['status']) ?>"
                            data-confirm="<?= e('Change ' . $v['name'] . ' status? ' . ((int)$v['upcoming_trips'] > 0 ? $v['upcoming_trips'] . ' upcoming trip(s) are booked on this vehicle.' : 'No upcoming trips are booked.')) ?>">
                      <?php foreach (['Available', 'Maintenance', 'Deactivated'] as $st): ?><option <?= $v['status'] === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
                    </select>
                  </form>
                <?php else: ?><?= statusBadge($v['status']) ?><?php endif; ?>
                <?php if ((int)$v['upcoming_trips'] > 0): ?><p class="text-[10px] font-mono text-slate-400 mt-1"><?= (int)$v['upcoming_trips'] ?> upcoming</p><?php endif; ?>
              </td>
              <td class="px-5 py-3 text-right">
                <?php if ($canEdit): ?>
                  <a href="<?= e(adminUrl(['section' => 'fleet', 'tab' => 'vehicles', 'q' => $f['q'], 'status' => $f['status'], 'category' => $f['category'], 'edit' => $editing ? '' : $v['id']])) ?>" class="text-xs font-bold text-emerald-700 hover:underline"><?= $editing ? 'Close' : 'Edit' ?></a>
                <?php endif; ?>
              </td>
            </tr>
            <?php if ($editing && $canEdit): ?>
              <tr class="bg-ecar-mint/40">
                <td colspan="9" class="px-5 py-5">
                  <form method="POST" action="admin.php?section=fleet" class="js-guarded-form js-expand grid grid-cols-2 md:grid-cols-7 gap-3 items-end">
                    <?= csrfField() ?><?= returnField(adminUrl(['section' => 'fleet', 'tab' => 'vehicles'])) ?>
                    <input type="hidden" name="action" value="vehicle_update"><input type="hidden" name="car_id" value="<?= e($v['id']) ?>">
                    <div><label class="<?= $labelCls ?>">Registration</label><input name="registration_plate" value="<?= e($v['registration_plate']) ?>" required class="<?= $inputCls ?> font-mono uppercase"></div>
                    <div><label class="<?= $labelCls ?>">Colour</label><input name="colour" value="<?= e($v['colour']) ?>" required class="<?= $inputCls ?>"></div>
                    <div><label class="<?= $labelCls ?>">MOT expiry</label><input type="date" name="mot_expiry" min="<?= e(date('Y-m-d', strtotime($today . ' +1 day'))) ?>" value="<?= e($v['mot_expiry']) ?>" required class="<?= $inputCls ?>"></div>
                    <div><label class="<?= $labelCls ?>">Seats</label><input type="number" name="seats" min="2" max="8" value="<?= (int)$v['seats'] ?>" required class="<?= $inputCls ?>"></div>
                    <div><label class="<?= $labelCls ?>">Bags</label><input type="number" name="bags" min="0" max="10" value="<?= (int)$v['bags'] ?>" class="<?= $inputCls ?>"></div>
                    <div><label class="<?= $labelCls ?>">Self-drive £/hr</label><input type="number" step="0.01" min="0.01" name="gross_price" value="<?= e($v['gross_price']) ?>" required class="<?= $inputCls ?>"></div>
                    <div><label class="<?= $labelCls ?>">Chauffeur £/hr</label><input type="number" step="0.01" min="0.01" name="chauffeur_price" value="<?= e($v['chauffeur_price']) ?>" required class="<?= $inputCls ?>"></div>
                    <div class="col-span-2 md:col-span-7 flex justify-end gap-2">
                      <a href="<?= e(adminUrl(['section' => 'fleet', 'tab' => 'vehicles'])) ?>" class="px-4 py-2 rounded-xl border border-slate-300 text-sm font-bold text-slate-600">Cancel</a>
                      <button type="submit" data-loading-text="Saving…" class="px-5 py-2 rounded-xl bg-ecar-green text-white text-sm font-bold">Save vehicle</button>
                    </div>
                  </form>
                </td>
              </tr>
            <?php endif; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>

<?php else: ?>
  <section data-animate="card" class="rounded-2xl bg-white border border-black/5 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-[10px] font-mono uppercase tracking-wider text-slate-500">
          <tr><th class="px-5 py-3">Chauffeur</th><th class="px-5 py-3">Vehicle</th><th class="px-5 py-3">Licence</th><th class="px-5 py-3">TFL badge</th><th class="px-5 py-3">Shift</th><th class="px-5 py-3">Rating</th><th class="px-5 py-3">Status</th><th class="px-5 py-3"></th></tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($view['drivers'] as $d): ?>
            <?php $editing = $view['editDriver'] === (int)$d['id']; ?>
            <tr data-animate="row" class="<?= $editing ? 'bg-ecar-mint/70' : 'hover:bg-slate-50' ?>">
              <td class="px-5 py-3">
                <div class="flex items-center gap-3">
                  <span class="w-10 h-10 rounded-full bg-ecar-forest text-white text-xs font-extrabold flex items-center justify-center"><?= e(initials($d['full_name'])) ?></span>
                  <div><p class="font-bold text-slate-900"><?= e($d['full_name']) ?></p><p class="text-[11px] font-mono text-slate-400"><?= e($d['phone']) ?> · <?= e($d['languages']) ?></p></div>
                </div>
              </td>
              <td class="px-5 py-3 text-xs"><p class="font-semibold text-slate-800"><?= e($d['car_name'] ?? '—') ?></p><p class="font-mono text-slate-400"><?= e($d['registration_plate'] ?? '') ?></p></td>
              <td class="px-5 py-3 font-mono text-[11px] text-slate-600"><?= e($d['licence_number'] ?? '—') ?></td>
              <td class="px-5 py-3"><p class="font-mono text-[11px] text-slate-500 mb-1"><?= e($d['tfl_badge_no']) ?></p><?= expiryBadge($d['tfl_expiry'], $d['tfl_days_left']) ?></td>
              <td class="px-5 py-3 text-xs text-slate-600"><?= e($d['shift_days'] ?? '') ?><br><span class="font-mono text-slate-400"><?= e($d['shift_hours'] ?? '') ?></span></td>
              <td class="px-5 py-3 text-xs"><span class="font-bold text-amber-600">★ <?= e(number_format((float)$d['rating'], 2)) ?></span><?php if ($d['review_avg']): ?><br><span class="text-slate-400 font-mono">reviews <?= e($d['review_avg']) ?></span><?php endif; ?></td>
              <td class="px-5 py-3"><?= statusBadge($d['status']) ?><?php if ((int)$d['upcoming_trips'] > 0): ?><p class="text-[10px] font-mono text-slate-400 mt-1"><?= (int)$d['upcoming_trips'] ?> upcoming</p><?php endif; ?></td>
              <td class="px-5 py-3 text-right"><?php if ($canEdit): ?><a href="<?= e(adminUrl(['section' => 'fleet', 'tab' => 'drivers', 'driver' => $editing ? '' : $d['id']])) ?>" class="text-xs font-bold text-emerald-700 hover:underline"><?= $editing ? 'Close' : 'Edit' ?></a><?php endif; ?></td>
            </tr>
            <?php if ($editing && $canEdit): ?>
              <tr class="bg-ecar-mint/40">
                <td colspan="8" class="px-5 py-5">
                  <form method="POST" action="admin.php?section=fleet" class="js-guarded-form js-expand grid grid-cols-2 md:grid-cols-6 gap-3 items-end">
                    <?= csrfField() ?><?= returnField(adminUrl(['section' => 'fleet', 'tab' => 'drivers'])) ?>
                    <input type="hidden" name="action" value="driver_update"><input type="hidden" name="driver_id" value="<?= (int)$d['id'] ?>">
                    <div><label class="<?= $labelCls ?>">Status</label>
                      <select name="status" class="<?= $inputCls ?>"><?php foreach (['Available', 'En-route', 'Busy', 'Off-duty', 'Suspended'] as $st): ?><option <?= $d['status'] === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?></select></div>
                    <div><label class="<?= $labelCls ?>">TFL expiry</label><input type="date" name="tfl_expiry" value="<?= e($d['tfl_expiry']) ?>" required class="<?= $inputCls ?>"></div>
                    <div><label class="<?= $labelCls ?>">UK mobile</label><input name="phone" value="<?= e($d['phone']) ?>" required class="<?= $inputCls ?>"></div>
                    <div><label class="<?= $labelCls ?>">Shift days</label><input name="shift_days" value="<?= e($d['shift_days'] ?? '') ?>" class="<?= $inputCls ?>"></div>
                    <div><label class="<?= $labelCls ?>">Shift hours</label><input name="shift_hours" value="<?= e($d['shift_hours'] ?? '') ?>" class="<?= $inputCls ?>"></div>
                    <div class="flex gap-2 justify-end">
                      <button type="submit" data-loading-text="Saving…" class="w-full h-10 rounded-xl bg-ecar-green text-white text-sm font-bold">Save</button>
                    </div>
                  </form>
                  <p class="text-[11px] text-slate-500 mt-2">Suspending a chauffeur removes the vehicle from Chauffeur search immediately. An expired TFL badge cannot be set to Available.</p>
                </td>
              </tr>
            <?php endif; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
<?php endif; ?>

<?php if ($canEdit): ?>
  <!-- Add vehicle modal -->
  <div id="modalAddVehicle" class="js-modal hidden fixed inset-0 z-[55] items-center justify-center p-4" <?= $oldVehicle ? 'data-auto-open' : '' ?>>
    <div class="js-modal-backdrop absolute inset-0 bg-black/55 backdrop-blur-sm" data-modal-close></div>
    <div class="js-modal-panel relative w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white shadow-2xl">
      <div class="px-6 py-4 bg-ecar-forest text-white flex items-center justify-between rounded-t-2xl">
        <div><p class="text-[10px] font-mono uppercase tracking-[0.22em] text-emerald-300">Fleet</p><h2 class="text-lg font-serif font-bold">Add a vehicle</h2></div>
        <button type="button" data-modal-close class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20">×</button>
      </div>
      <form method="POST" action="admin.php?section=fleet" class="js-guarded-form p-6 grid grid-cols-2 gap-4">
        <?= csrfField() ?><?= returnField(adminUrl(['section' => 'fleet', 'tab' => 'vehicles'])) ?><input type="hidden" name="action" value="vehicle_create">
        <div><label class="<?= $labelCls ?>">Make *</label><input name="make" required value="<?= e($oldVehicle['make'] ?? '') ?>" placeholder="e.g. Mercedes-Benz" class="<?= $inputCls ?>"></div>
        <div><label class="<?= $labelCls ?>">Model *</label><input name="model" required value="<?= e($oldVehicle['model'] ?? '') ?>" placeholder="e.g. EQE Saloon" class="<?= $inputCls ?>"></div>
        <div><label class="<?= $labelCls ?>">Category *</label><select name="category" required class="<?= $inputCls ?>"><?php foreach ($categories as $val => $label): ?><option value="<?= e($val) ?>" <?= ($oldVehicle['category'] ?? '') === $val ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div><label class="<?= $labelCls ?>">Service type *</label><select name="service_type" required class="<?= $inputCls ?>"><?php foreach ($serviceLabels as $val => $label): ?><option value="<?= e($val) ?>" <?= ($oldVehicle['service_type'] ?? '') === $val ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?></select></div>
        <div><label class="<?= $labelCls ?>">Registration (UK) *</label><input name="registration_plate" required value="<?= e($oldVehicle['registration_plate'] ?? '') ?>" placeholder="LD24 ABC" class="<?= $inputCls ?> font-mono uppercase"></div>
        <div><label class="<?= $labelCls ?>">Colour *</label><input name="colour" required value="<?= e($oldVehicle['colour'] ?? '') ?>" placeholder="Obsidian Black" class="<?= $inputCls ?>"></div>
        <div><label class="<?= $labelCls ?>">MOT expiry *</label><input type="date" name="mot_expiry" required min="<?= e(date('Y-m-d', strtotime($today . ' +1 day'))) ?>" value="<?= e($oldVehicle['mot_expiry'] ?? '') ?>" class="<?= $inputCls ?>"></div>
        <div><label class="<?= $labelCls ?>">Fuel</label><input name="fuel_type" value="<?= e($oldVehicle['fuel_type'] ?? '') ?>" placeholder="100% Electric" class="<?= $inputCls ?>"></div>
        <div><label class="<?= $labelCls ?>">Seats *</label><input type="number" name="seats" min="2" max="8" required value="<?= e($oldVehicle['seats'] ?? 4) ?>" class="<?= $inputCls ?>"></div>
        <div><label class="<?= $labelCls ?>">Bags</label><input type="number" name="bags" min="0" max="10" value="<?= e($oldVehicle['bags'] ?? 2) ?>" class="<?= $inputCls ?>"></div>
        <div><label class="<?= $labelCls ?>">Self-drive £/hr *</label><input type="number" step="0.01" min="0.01" name="gross_price" required value="<?= e($oldVehicle['gross_price'] ?? '') ?>" class="<?= $inputCls ?>"></div>
        <div><label class="<?= $labelCls ?>">Chauffeur £/hr *</label><input type="number" step="0.01" min="0.01" name="chauffeur_price" required value="<?= e($oldVehicle['chauffeur_price'] ?? '') ?>" class="<?= $inputCls ?>"></div>
        <div class="col-span-2"><label class="<?= $labelCls ?>">Image URL</label><input type="url" name="image_url" value="<?= e($oldVehicle['image_url'] ?? '') ?>" placeholder="https://… (optional)" class="<?= $inputCls ?>"></div>
        <div class="col-span-2"><label class="<?= $labelCls ?>">Description</label><textarea name="description" rows="2" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 text-sm"><?= e($oldVehicle['description'] ?? '') ?></textarea></div>
        <div class="col-span-2 flex justify-end gap-2 pt-2">
          <button type="button" data-modal-close class="px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-600">Cancel</button>
          <button type="submit" data-loading-text="Adding…" class="px-5 py-2.5 rounded-xl bg-ecar-green text-white text-sm font-bold">Add to fleet</button>
        </div>
      </form>
    </div>
  </div>

  <!-- Add driver modal -->
  <div id="modalAddDriver" class="js-modal hidden fixed inset-0 z-[55] items-center justify-center p-4" <?= $oldDriver ? 'data-auto-open' : '' ?>>
    <div class="js-modal-backdrop absolute inset-0 bg-black/55 backdrop-blur-sm" data-modal-close></div>
    <div class="js-modal-panel relative w-full max-w-2xl max-h-[90vh] overflow-y-auto rounded-2xl bg-white shadow-2xl">
      <div class="px-6 py-4 bg-ecar-forest text-white flex items-center justify-between rounded-t-2xl">
        <div><p class="text-[10px] font-mono uppercase tracking-[0.22em] text-emerald-300">Fleet</p><h2 class="text-lg font-serif font-bold">Add a chauffeur</h2></div>
        <button type="button" data-modal-close class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20">×</button>
      </div>
      <?php if (empty($view['freeCars'])): ?>
        <p class="p-6 text-sm text-slate-600">Every chauffeur vehicle already has a driver. Add a Chauffeur or Both vehicle first.</p>
      <?php else: ?>
        <form method="POST" action="admin.php?section=fleet" class="js-guarded-form p-6 grid grid-cols-2 gap-4">
          <?= csrfField() ?><?= returnField(adminUrl(['section' => 'fleet', 'tab' => 'drivers'])) ?><input type="hidden" name="action" value="driver_create">
          <div><label class="<?= $labelCls ?>">Full name *</label><input name="full_name" required value="<?= e($oldDriver['full_name'] ?? '') ?>" class="<?= $inputCls ?>"></div>
          <div><label class="<?= $labelCls ?>">UK mobile *</label><input name="phone" required value="<?= e($oldDriver['phone'] ?? '') ?>" placeholder="+44 7700 900123" class="<?= $inputCls ?>"></div>
          <div><label class="<?= $labelCls ?>">Driving licence no. *</label><input name="licence_number" required maxlength="16" value="<?= e($oldDriver['licence_number'] ?? '') ?>" placeholder="16 characters" class="<?= $inputCls ?> font-mono uppercase"></div>
          <div><label class="<?= $labelCls ?>">TFL PHV badge *</label><input name="tfl_badge_no" required value="<?= e($oldDriver['tfl_badge_no'] ?? '') ?>" placeholder="TFL-PHV-00000" class="<?= $inputCls ?> font-mono"></div>
          <div><label class="<?= $labelCls ?>">TFL expiry *</label><input type="date" name="tfl_expiry" required min="<?= e(date('Y-m-d', strtotime($today . ' +1 day'))) ?>" value="<?= e($oldDriver['tfl_expiry'] ?? '') ?>" class="<?= $inputCls ?>"></div>
          <div><label class="<?= $labelCls ?>">Assigned vehicle *</label><select name="car_id" required class="<?= $inputCls ?>"><?php foreach ($view['freeCars'] as $c): ?><option value="<?= e($c['id']) ?>" <?= ($oldDriver['car_id'] ?? '') === $c['id'] ? 'selected' : '' ?>><?= e($c['name'] . ' · ' . $c['registration_plate']) ?></option><?php endforeach; ?></select></div>
          <div><label class="<?= $labelCls ?>">Experience (years)</label><input type="number" min="0" max="50" name="experience_years" value="<?= e($oldDriver['experience_years'] ?? 3) ?>" class="<?= $inputCls ?>"></div>
          <div><label class="<?= $labelCls ?>">Languages</label><input name="languages" value="<?= e($oldDriver['languages'] ?? 'English') ?>" class="<?= $inputCls ?>"></div>
          <div><label class="<?= $labelCls ?>">Shift days</label><input name="shift_days" value="<?= e($oldDriver['shift_days'] ?? 'Mon-Fri') ?>" class="<?= $inputCls ?>"></div>
          <div><label class="<?= $labelCls ?>">Shift hours</label><input name="shift_hours" value="<?= e($oldDriver['shift_hours'] ?? '07:00-19:00') ?>" class="<?= $inputCls ?>"></div>
          <div class="col-span-2 flex justify-end gap-2 pt-2">
            <button type="button" data-modal-close class="px-4 py-2.5 rounded-xl border border-slate-300 text-sm font-bold text-slate-600">Cancel</button>
            <button type="submit" data-loading-text="Adding…" class="px-5 py-2.5 rounded-xl bg-ecar-green text-white text-sm font-bold">Add chauffeur</button>
          </div>
        </form>
      <?php endif; ?>
    </div>
  </div>
<?php endif; ?>
