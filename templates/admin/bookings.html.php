<?php
$baseParams = ['section' => 'bookings', 'q' => $view['q'], 'status' => $view['status'], 'channel' => $view['channel']];
$detail = $view['detail'];
$statusOptions = ['' => 'All statuses', 'CONFIRMED' => 'Confirmed', 'PENDING_PAYMENT' => 'Pending Payment', 'COMPLETED' => 'Completed', 'CANCELLED' => 'Cancelled', 'EXPIRED' => 'Expired'];
$channelOptions = ['' => 'All channels', 'ONLINE' => 'Online', 'CALL_CENTRE' => 'Call Centre', 'IN_PERSON' => 'In Person'];
?>

<section data-animate="card" class="rounded-2xl bg-white border border-black/5 p-5 shadow-sm">
  <form method="GET" action="admin.php" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
    <input type="hidden" name="section" value="bookings">
    <div class="md:col-span-6">
      <label for="bkQ" class="block text-[11px] font-mono uppercase tracking-wider text-slate-500 mb-1">Search bookings</label>
      <div class="relative">
        <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"><?= svgIcon('M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z', 'w-4 h-4') ?></span>
        <input id="bkQ" type="text" name="q" value="<?= e($view['q']) ?>" placeholder="Booking ref, customer name, email, phone or plate (min 3 chars)"
               class="w-full h-11 pl-10 pr-3 rounded-xl border <?= $view['searchError'] ? 'border-rose-400 bg-rose-50/40' : 'border-slate-300 bg-slate-50' ?> text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white">
      </div>
    </div>
    <div class="md:col-span-2">
      <label class="block text-[11px] font-mono uppercase tracking-wider text-slate-500 mb-1">Status</label>
      <select name="status" class="js-autosubmit w-full h-11 px-3 rounded-xl border border-slate-300 bg-slate-50 text-sm">
        <?php foreach ($statusOptions as $val => $label): ?><option value="<?= e($val) ?>" <?= $view['status'] === $val ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-2">
      <label class="block text-[11px] font-mono uppercase tracking-wider text-slate-500 mb-1">Channel</label>
      <select name="channel" class="js-autosubmit w-full h-11 px-3 rounded-xl border border-slate-300 bg-slate-50 text-sm">
        <?php foreach ($channelOptions as $val => $label): ?><option value="<?= e($val) ?>" <?= $view['channel'] === $val ? 'selected' : '' ?>><?= e($label) ?></option><?php endforeach; ?>
      </select>
    </div>
    <div class="md:col-span-2 flex gap-2">
      <button type="submit" class="flex-1 h-11 rounded-xl bg-ecar-ink hover:bg-black text-white text-sm font-bold">Search</button>
      <?php if ($view['q'] !== '' || $view['status'] !== '' || $view['channel'] !== ''): ?>
        <a href="<?= e(adminUrl(['section' => 'bookings'])) ?>" class="h-11 px-3 rounded-xl border border-slate-300 text-sm font-bold text-slate-600 flex items-center">Reset</a>
      <?php endif; ?>
    </div>
  </form>
  <?php if ($view['searchError']): ?>
    <p class="mt-2 text-xs font-semibold text-rose-700"><?= e($view['searchError']) ?></p>
  <?php endif; ?>
</section>

<section data-animate="card" class="rounded-2xl bg-white border border-black/5 shadow-sm overflow-hidden">
  <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
    <h2 class="text-sm font-extrabold text-slate-900"><?= count($view['results']) ?> booking(s)<?= count($view['results']) >= 60 ? ' · showing latest 60' : '' ?></h2>
    <p class="text-[11px] font-mono text-slate-400">Click a row to open the booking drawer</p>
  </div>
  <?php if (empty($view['results'])): ?>
    <div class="p-10 text-center">
      <p class="text-base font-bold text-slate-900">No bookings found</p>
      <p class="text-sm text-slate-500 mt-1">Check the booking reference, phone number or plate and try again.</p>
    </div>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-[10px] font-mono uppercase tracking-wider text-slate-500">
          <tr>
            <th class="px-5 py-3">Ref</th><th class="px-5 py-3">Customer</th><th class="px-5 py-3">Vehicle &amp; route</th>
            <th class="px-5 py-3">Pick-up</th><th class="px-5 py-3">Channel</th><th class="px-5 py-3 text-right">Total</th><th class="px-5 py-3">Status</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($view['results'] as $b): ?>
            <?php $rowUrl = adminUrl($baseParams + ['ref' => $b['ref']]); ?>
            <tr data-animate="row" data-href="<?= e($rowUrl) ?>" class="admin-row cursor-pointer hover:bg-ecar-mint/60 transition <?= ($detail && $detail['booking']['ref'] === $b['ref']) ? 'bg-ecar-mint' : '' ?>">
              <td class="px-5 py-3 font-mono font-bold text-slate-900"><a href="<?= e($rowUrl) ?>" class="hover:underline"><?= e($b['ref']) ?></a></td>
              <td class="px-5 py-3">
                <p class="font-semibold text-slate-800"><?= e($b['customer_name'] ?? '—') ?></p>
                <p class="text-xs text-slate-500"><?= e(maskEmailAddress($b['user_email'])) ?></p>
              </td>
              <td class="px-5 py-3">
                <p class="font-semibold text-slate-800"><?= e($b['vehicle_type']) ?> <span class="font-mono text-[11px] text-slate-400"><?= e($b['registration_plate'] ?? '') ?></span></p>
                <p class="text-xs text-slate-500 max-w-xs truncate"><?= e($b['pickup']) ?> → <?= e($b['dropoff']) ?></p>
              </td>
              <td class="px-5 py-3 font-mono text-xs text-slate-700 whitespace-nowrap"><?= e(shortDateTime($b['pickup_at'])) ?></td>
              <td class="px-5 py-3"><?= statusBadge($b['channel'] ?? 'ONLINE') ?></td>
              <td class="px-5 py-3 text-right font-mono font-bold text-slate-900"><?= e(money($b['total_payable'])) ?></td>
              <td class="px-5 py-3"><?= statusBadge($b['status']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php if ($detail): ?>
  <?php
    $b = $detail['booking'];
    $closeUrl = adminUrl($baseParams);
    $reveal = !empty($view['revealContact']);
    $isLocked = in_array($b['status'], ['CANCELLED', 'COMPLETED', 'EXPIRED'], true);
  ?>
  <!-- Booking drawer (US-27a AC3) -->
  <div class="js-drawer fixed inset-0 z-50" data-close-url="<?= e($closeUrl) ?>">
    <a href="<?= e($closeUrl) ?>" class="js-drawer-backdrop absolute inset-0 bg-black/45 backdrop-blur-[2px]" aria-label="Close drawer"></a>
    <aside class="js-drawer-panel absolute right-0 top-0 h-full w-full max-w-xl bg-white shadow-2xl flex flex-col" role="dialog" aria-modal="true" aria-labelledby="drawerTitle">
      <div class="px-6 py-5 bg-ecar-forest text-white flex items-start justify-between gap-4">
        <div>
          <p class="text-[10px] font-mono uppercase tracking-[0.22em] text-emerald-300">Booking</p>
          <h2 id="drawerTitle" class="font-mono text-2xl font-bold"><?= e($b['ref']) ?></h2>
          <div class="flex flex-wrap gap-2 mt-2"><?= statusBadge($b['status']) ?> <?= statusBadge($b['channel'] ?? 'ONLINE') ?>
            <?php if (!empty($b['vip_tag'])): ?><span class="px-2.5 py-0.5 rounded-full bg-amber-300 text-amber-950 text-[11px] font-mono font-bold">VIP</span><?php endif; ?>
          </div>
        </div>
        <a href="<?= e($closeUrl) ?>" class="js-drawer-close w-9 h-9 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-lg" aria-label="Close">×</a>
      </div>

      <div class="flex-1 overflow-y-auto p-6 space-y-6">
        <div class="grid grid-cols-2 gap-4 text-sm" data-drawer-item>
          <div class="col-span-2 rounded-xl bg-slate-50 p-4">
            <p class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Service</p>
            <p class="font-bold text-slate-900"><?= e($b['service_title']) ?></p>
            <p class="text-xs text-slate-500 mt-1"><?= e($b['driver_vehicle']) ?><?= !empty($b['colour']) ? ' · ' . e($b['colour']) : '' ?></p>
          </div>
          <div><p class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Pick-up</p><p class="font-semibold text-slate-800"><?= e($b['pickup']) ?></p></div>
          <div><p class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Drop-off</p><p class="font-semibold text-slate-800"><?= e($b['dropoff']) ?></p></div>
          <div><p class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Schedule</p><p class="font-mono text-xs text-slate-800"><?= e($b['schedule']) ?></p><p class="text-xs text-slate-500"><?= e($b['duration_label']) ?></p></div>
          <div><p class="text-[10px] font-mono uppercase tracking-wider text-slate-400">Driver / allocation</p><p class="font-semibold text-slate-800"><?= e($b['driver_name']) ?></p></div>
        </div>

        <div class="rounded-xl border border-slate-200 p-4 space-y-2" data-drawer-item>
          <div class="flex items-center justify-between">
            <p class="text-xs font-extrabold text-slate-900">Customer</p>
            <?php if (!$reveal): ?><span class="text-[10px] font-mono font-bold text-amber-800 bg-amber-50 border border-amber-200 rounded px-2 py-0.5">MASKED · verify caller to reveal</span><?php endif; ?>
          </div>
          <p class="text-sm font-semibold text-slate-800"><?= e($b['customer_name'] ?? '—') ?></p>
          <p class="text-xs font-mono text-slate-600"><?= e($reveal ? ($b['customer_email'] ?? $b['user_email']) : maskEmailAddress($b['customer_email'] ?? $b['user_email'])) ?> · <?= e($reveal ? ($b['customer_phone'] ?? '') : maskPhoneNumber($b['customer_phone'] ?? '')) ?></p>
          <?php if (!empty($b['created_by_name'])): ?><p class="text-xs text-slate-500">Created by staff: <strong><?= e($b['created_by_name']) ?></strong></p><?php endif; ?>
        </div>

        <div class="rounded-xl bg-ecar-paper p-4 text-sm space-y-1.5" data-drawer-item>
          <p class="text-xs font-extrabold text-slate-900 mb-1">Fare</p>
          <div class="flex justify-between"><span class="text-slate-600">Payment method</span><span class="font-mono"><?= e($b['payment_method']) ?></span></div>
          <div class="flex justify-between"><span class="text-slate-600">Tariff</span><span class="font-mono text-xs"><?= ($b['channel'] ?? 'ONLINE') === 'ONLINE' ? 'Online −15% + VAT' : 'Standard Gross + VAT' ?></span></div>
          <div class="flex justify-between pt-2 border-t border-black/10"><span class="font-bold">Total</span><span class="font-mono font-extrabold text-emerald-800"><?= e(money($b['total_payable'])) ?></span></div>
          <?php if ($b['status'] === 'CANCELLED' && !empty($b['cancel_reason'])): ?><p class="text-xs text-rose-700 pt-1">Cancel reason: <?= e($b['cancel_reason']) ?></p><?php endif; ?>
        </div>

        <?php if ($detail['review']): $r = $detail['review']; ?>
          <div class="rounded-xl border border-slate-200 p-4" data-drawer-item>
            <p class="text-xs font-extrabold text-slate-900 mb-2">Customer review</p>
            <p class="text-sm text-amber-500 tracking-widest"><?= str_repeat('★', (int)$r['rating_overall']) ?><span class="text-slate-300"><?= str_repeat('★', 5 - (int)$r['rating_overall']) ?></span></p>
            <p class="text-xs text-slate-500 font-mono">Driver <?= (int)$r['rating_driver'] ?>/5 · Vehicle <?= (int)$r['rating_vehicle'] ?>/5<?= $r['complaint_tags'] ? ' · ' . e($r['complaint_tags']) : '' ?></p>
            <?php if ($r['comment']): ?><p class="text-sm text-slate-700 mt-1">“<?= e($r['comment']) ?>”</p><?php endif; ?>
          </div>
        <?php endif; ?>

        <!-- Internal notes (append-only, staff only) -->
        <div class="space-y-3" data-drawer-item>
          <p class="text-xs font-extrabold text-slate-900">Internal notes <span class="font-normal text-slate-400">· staff only, append-only</span></p>
          <?php if ($canEdit): ?>
            <form method="POST" action="admin.php?section=bookings" class="js-guarded-form space-y-2">
              <?= csrfField() ?><?= returnField(adminUrl($baseParams + ['ref' => $b['ref']])) ?>
              <input type="hidden" name="action" value="booking_note">
              <input type="hidden" name="ref" value="<?= e($b['ref']) ?>">
              <textarea name="note" rows="2" maxlength="1000" required placeholder="Add a note for the team…" class="js-char-count w-full px-3 py-2 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white" data-max="1000"></textarea>
              <div class="flex items-center justify-between"><span class="js-char-counter text-[11px] font-mono text-slate-400">0 / 1000</span>
                <button type="submit" data-loading-text="Saving…" class="px-4 py-2 rounded-xl bg-ecar-green hover:bg-ecar-greenDark text-white text-xs font-bold">Save note</button></div>
            </form>
          <?php endif; ?>
          <?php if (empty($detail['notes'])): ?>
            <p class="text-xs text-slate-400">No notes yet.</p>
          <?php else: ?>
            <?php foreach ($detail['notes'] as $n): ?>
              <div class="rounded-xl bg-amber-50/60 border border-amber-100 px-3 py-2">
                <p class="text-sm text-slate-800 whitespace-pre-line"><?= e($n['note']) ?></p>
                <p class="text-[11px] font-mono text-slate-400 mt-1"><?= e($n['staff_name'] ?? 'Staff') ?> · <?= e(shortDateTime($n['created_at'])) ?></p>
              </div>
            <?php endforeach; ?>
          <?php endif; ?>
        </div>

        <!-- History tab: communications + audit -->
        <div class="space-y-3" data-drawer-item>
          <p class="text-xs font-extrabold text-slate-900">History <span class="font-normal text-slate-400">· read-only</span></p>
          <?php
            $history = [];
            foreach ($detail['communications'] as $c) {
                $history[] = ['at' => $c['created_at'], 'title' => $c['channel'] . ' · ' . ($c['subject'] ?: mb_substr($c['body'], 0, 60)), 'meta' => $c['delivery_status'] . ' → ' . ($reveal ? $c['recipient'] : ($c['channel'] === 'SMS' ? maskPhoneNumber($c['recipient']) : maskEmailAddress($c['recipient']))), 'dot' => 'bg-sky-500'];
            }
            foreach ($detail['audit'] as $a) {
                $history[] = ['at' => $a['created_at'], 'title' => $a['action'], 'meta' => $a['actor_name'] . ($a['details'] ? ' · ' . $a['details'] : ''), 'dot' => 'bg-emerald-500'];
            }
            usort($history, function ($x, $y) { return strcmp($y['at'], $x['at']); });
          ?>
          <?php if (empty($history)): ?>
            <p class="text-xs text-slate-400">No history recorded.</p>
          <?php else: ?>
            <ol class="relative border-l border-slate-200 ml-1.5 space-y-3">
              <?php foreach (array_slice($history, 0, 15) as $h): ?>
                <li class="ml-4">
                  <span class="absolute -left-[5px] mt-1.5 w-2.5 h-2.5 rounded-full <?= $h['dot'] ?> ring-4 ring-white"></span>
                  <p class="text-sm text-slate-800"><?= e($h['title']) ?></p>
                  <p class="text-[11px] font-mono text-slate-400"><?= e(shortDateTime($h['at'])) ?> · <?= e($h['meta']) ?></p>
                </li>
              <?php endforeach; ?>
            </ol>
          <?php endif; ?>
        </div>

        <?php if ($isLocked): ?>
          <p class="text-xs text-slate-500 bg-slate-50 rounded-xl p-3" data-drawer-item>This booking is <?= e(strtolower($b['status'])) ?>, so amend and cancel actions are disabled.</p>
        <?php endif; ?>
      </div>
    </aside>
  </div>
<?php endif; ?>
