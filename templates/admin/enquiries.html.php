<?php
$f = $view['filters'];
$ticket = $view['ticket'];
$counts = $view['counts'];
$listParams = ['section' => 'enquiries', 'status' => $f['status'], 'category' => $f['category'], 'priority' => $f['priority'], 'q' => $f['q'], 'mine' => $f['mine'] ? 1 : ''];
$statusTabs = ['' => 'All', 'Open' => 'Open', 'In Progress' => 'In Progress', 'Resolved' => 'Resolved'];
$totalCount = array_sum($counts);
?>

<!-- Status tabs + filters -->
<section data-animate="card" class="rounded-2xl bg-white border border-black/5 p-4 shadow-sm space-y-4">
  <div class="flex flex-wrap items-center gap-2">
    <?php foreach ($statusTabs as $val => $label): ?>
      <?php $n = $val === '' ? $totalCount : (int)($counts[$val] ?? 0); $active = $f['status'] === $val; ?>
      <a href="<?= e(adminUrl(array_merge($listParams, ['status' => $val]))) ?>" class="px-4 py-2 rounded-full text-xs font-bold border transition <?= $active ? 'bg-ecar-ink text-white border-ecar-ink' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-400' ?>">
        <?= e($label) ?> <span class="ml-1 font-mono <?= $active ? 'text-emerald-300' : 'text-slate-400' ?>"><?= $n ?></span>
      </a>
    <?php endforeach; ?>
    <a href="<?= e(adminUrl(array_merge($listParams, ['mine' => $f['mine'] ? '' : 1]))) ?>" class="ml-auto px-4 py-2 rounded-full text-xs font-bold border transition <?= $f['mine'] ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-white text-slate-600 border-slate-200 hover:border-slate-400' ?>">
      Assigned to me
    </a>
  </div>
  <form method="GET" action="admin.php" class="grid grid-cols-1 md:grid-cols-12 gap-3">
    <input type="hidden" name="section" value="enquiries">
    <input type="hidden" name="status" value="<?= e($f['status']) ?>">
    <?php if ($f['mine']): ?><input type="hidden" name="mine" value="1"><?php endif; ?>
    <input type="text" name="q" value="<?= e($f['q']) ?>" placeholder="Search ticket ID, name, email or booking ref" class="md:col-span-6 h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white">
    <select name="category" class="js-autosubmit md:col-span-2 h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 text-sm">
      <option value="">All categories</option>
      <?php foreach (['General', 'Booking', 'Payment', 'Lost Property', 'Complaint', 'Corporate'] as $c): ?><option <?= $f['category'] === $c ? 'selected' : '' ?>><?= e($c) ?></option><?php endforeach; ?>
    </select>
    <select name="priority" class="js-autosubmit md:col-span-2 h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 text-sm">
      <option value="">Any priority</option>
      <?php foreach (['High', 'Normal'] as $p): ?><option <?= $f['priority'] === $p ? 'selected' : '' ?>><?= e($p) ?></option><?php endforeach; ?>
    </select>
    <button type="submit" class="md:col-span-2 h-10 rounded-xl bg-ecar-ink text-white text-sm font-bold">Filter</button>
  </form>
</section>

<div class="grid grid-cols-1 xl:grid-cols-5 gap-6 items-start">
  <!-- Ticket list -->
  <section data-animate="card" class="xl:col-span-2 rounded-2xl bg-white border border-black/5 shadow-sm overflow-hidden">
    <?php if (empty($view['tickets'])): ?>
      <div class="p-10 text-center">
        <p class="font-bold text-slate-900">No enquiries match your filters</p>
        <a href="<?= e(adminUrl(['section' => 'enquiries'])) ?>" class="inline-block mt-3 text-xs font-bold text-emerald-700 hover:underline">Clear filters</a>
      </div>
    <?php else: ?>
      <ul class="divide-y divide-slate-100 max-h-[70vh] overflow-y-auto">
        <?php foreach ($view['tickets'] as $t): ?>
          <?php $sla = enquirySlaLevel($t); $isOpen = $ticket && (int)$ticket['id'] === (int)$t['id']; ?>
          <li data-animate="row">
            <a href="<?= e(adminUrl($listParams + ['ticket' => $t['id']])) ?>" class="block px-5 py-4 transition <?= $isOpen ? 'bg-ecar-mint' : 'hover:bg-slate-50' ?> <?= $sla === 'red' ? 'border-l-4 border-rose-500' : ($sla === 'amber' ? 'border-l-4 border-amber-400' : 'border-l-4 border-transparent') ?>">
              <div class="flex items-center justify-between gap-2">
                <span class="font-mono text-xs font-bold text-slate-500"><?= e($t['ticket_code']) ?></span>
                <span class="flex items-center gap-1.5">
                  <?php if ($t['priority'] === 'High'): ?><?= statusBadge('High') ?><?php endif; ?>
                  <?= statusBadge($t['status']) ?>
                </span>
              </div>
              <p class="mt-1 text-sm font-bold text-slate-900 truncate"><?= e($t['subject'] ?: mb_substr($t['message'], 0, 60)) ?></p>
              <p class="text-xs text-slate-500 truncate"><?= e($t['name']) ?> · <?= e($t['category']) ?><?= $t['booking_ref'] ? ' · ' . e($t['booking_ref']) : '' ?></p>
              <div class="flex items-center justify-between mt-2 text-[11px] font-mono">
                <span class="<?= $sla === 'red' ? 'text-rose-700 font-bold' : ($sla === 'amber' ? 'text-amber-700 font-bold' : 'text-slate-400') ?>">
                  <?= $sla === 'red' ? 'SLA breached · ' : ($sla === 'amber' ? 'SLA warning · ' : '') ?><?= e(formatAgeMinutes($t['age_minutes'])) ?> ago
                </span>
                <span class="text-slate-400"><?= e($t['assignee_name'] ?? 'Unassigned') ?></span>
              </div>
            </a>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <!-- Ticket detail -->
  <section data-animate="card" class="xl:col-span-3 rounded-2xl bg-white border border-black/5 shadow-sm">
    <?php if (!$ticket): ?>
      <div class="p-12 text-center">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-ecar-mint text-emerald-700 flex items-center justify-center"><?= svgIcon('M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z', 'w-7 h-7') ?></div>
        <p class="mt-4 font-bold text-slate-900">Select a ticket</p>
        <p class="text-sm text-slate-500">Open a ticket from the inbox to read the thread and reply.</p>
      </div>
    <?php else: ?>
      <?php
        $sla = enquirySlaLevel($ticket);
        $mine = (int)($ticket['assignee_staff_id'] ?? 0) === (int)$staff['id'];
        $canReply = $canEdit && $ticket['status'] !== 'Resolved' && (empty($ticket['assignee_staff_id']) || $mine || $staffRole === 'admin');
        $firstName = explode(' ', trim($ticket['name']))[0];
      ?>
      <div class="p-6 border-b border-slate-100 space-y-3" data-ticket-head>
        <div class="flex flex-wrap items-start justify-between gap-3">
          <div>
            <p class="font-mono text-xs font-bold text-slate-500"><?= e($ticket['ticket_code']) ?> · <?= e($ticket['category']) ?></p>
            <h2 class="text-xl font-extrabold text-slate-900"><?= e($ticket['subject'] ?: 'Customer enquiry') ?></h2>
          </div>
          <div class="flex items-center gap-2"><?php if ($ticket['priority'] === 'High'): ?><?= statusBadge('High') ?><?php endif; ?><?= statusBadge($ticket['status']) ?></div>
        </div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-xs">
          <div class="rounded-xl bg-slate-50 p-3"><p class="font-mono uppercase text-[10px] text-slate-400">Customer</p><p class="font-bold text-slate-800 truncate"><?= e($ticket['name']) ?></p><p class="text-slate-500 truncate"><?= e($ticket['email']) ?></p></div>
          <div class="rounded-xl bg-slate-50 p-3"><p class="font-mono uppercase text-[10px] text-slate-400">Booking</p>
            <?php if ($ticket['booking_ref'] && staffCan($permissions, 'bookings')): ?>
              <a class="font-mono font-bold text-emerald-700 hover:underline" href="<?= e(adminUrl(['section' => 'bookings', 'q' => $ticket['booking_ref'], 'ref' => $ticket['booking_ref']])) ?>"><?= e($ticket['booking_ref']) ?> ↗</a>
            <?php else: ?><p class="font-mono font-bold text-slate-800"><?= e($ticket['booking_ref'] ?: '—') ?></p><?php endif; ?>
          </div>
          <div class="rounded-xl <?= $sla === 'red' ? 'bg-rose-50' : ($sla === 'amber' ? 'bg-amber-50' : 'bg-slate-50') ?> p-3"><p class="font-mono uppercase text-[10px] text-slate-400">Age</p><p class="font-bold text-slate-800"><?= e(formatAgeMinutes($ticket['age_minutes'])) ?></p></div>
          <div class="rounded-xl bg-slate-50 p-3"><p class="font-mono uppercase text-[10px] text-slate-400">Assignee</p><p class="font-bold text-slate-800 truncate"><?= e($ticket['assignee_name'] ?? 'Unassigned') ?></p></div>
        </div>
        <?php if ($canEdit): ?>
          <div class="flex flex-wrap gap-2">
            <?php if ($ticket['status'] !== 'Resolved' && !$mine): ?>
              <form method="POST" action="admin.php?section=enquiries" class="js-guarded-form">
                <?= csrfField() ?><?= returnField() ?><input type="hidden" name="action" value="enquiry_assign"><input type="hidden" name="ticket_id" value="<?= (int)$ticket['id'] ?>">
                <button type="submit" data-loading-text="Claiming…" class="px-4 py-2 rounded-xl bg-ecar-ink text-white text-xs font-bold disabled:opacity-50" <?= !empty($ticket['assignee_staff_id']) ? 'disabled title="Already assigned"' : '' ?>>Claim ticket</button>
              </form>
            <?php endif; ?>
            <?php if ($ticket['status'] === 'Resolved'): ?>
              <form method="POST" action="admin.php?section=enquiries" class="js-guarded-form">
                <?= csrfField() ?><?= returnField() ?><input type="hidden" name="action" value="enquiry_reopen"><input type="hidden" name="ticket_id" value="<?= (int)$ticket['id'] ?>">
                <button type="submit" data-loading-text="Reopening…" class="px-4 py-2 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold">Reopen ticket</button>
              </form>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Thread -->
      <div class="p-6 space-y-4 bg-ecar-paper/40 max-h-[44vh] overflow-y-auto">
        <?php foreach ($ticket['messages'] as $m): ?>
          <?php $isStaff = $m['sender_type'] === 'staff'; ?>
          <div data-animate="bubble" class="flex <?= $isStaff ? 'justify-end' : 'justify-start' ?>">
            <div class="max-w-[85%] rounded-2xl px-4 py-3 shadow-sm <?= $isStaff ? 'bg-ecar-forest text-white rounded-br-md' : 'bg-white border border-slate-200 text-slate-800 rounded-bl-md' ?>">
              <p class="text-sm whitespace-pre-line"><?= e($m['body']) ?></p>
              <p class="text-[10px] font-mono mt-1.5 <?= $isStaff ? 'text-emerald-300' : 'text-slate-400' ?>"><?= e($isStaff ? ($m['staff_name'] ?? 'Staff') : $ticket['name']) ?> · <?= e(shortDateTime($m['created_at'])) ?></p>
            </div>
          </div>
        <?php endforeach; ?>
      </div>

      <!-- Reply -->
      <div class="p-6 border-t border-slate-100">
        <?php if ($canReply): ?>
          <form method="POST" action="admin.php?section=enquiries" class="js-guarded-form space-y-3" id="replyForm">
            <?= csrfField() ?><?= returnField() ?>
            <input type="hidden" name="action" value="enquiry_reply"><input type="hidden" name="ticket_id" value="<?= (int)$ticket['id'] ?>">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <label for="replyBody" class="text-xs font-extrabold text-slate-900">Reply by email</label>
              <select id="replyTemplate" class="h-9 px-3 rounded-lg border border-slate-300 bg-slate-50 text-xs"
                      data-first-name="<?= e($firstName) ?>" data-booking-ref="<?= e($ticket['booking_ref'] ?: $ticket['ticket_code']) ?>" data-staff-name="<?= e(explode(' ', $staff['full_name'])[0]) ?>">
                <option value="">Insert template…</option>
                <?php foreach ($view['templates'] as $key => $tpl): ?><option value="<?= e($key) ?>" data-template="<?= e($tpl) ?>"><?= e(ucfirst($key)) ?></option><?php endforeach; ?>
              </select>
            </div>
            <textarea id="replyBody" name="body" rows="6" maxlength="5000" required data-max="5000" placeholder="Write your reply to <?= e($firstName) ?>…"
                      class="js-char-count w-full px-4 py-3 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white"><?= e($view['draft']) ?></textarea>
            <div class="flex items-center justify-between gap-3">
              <span class="js-char-counter text-[11px] font-mono text-slate-400">0 / 5000</span>
              <span class="js-placeholder-warning hidden text-[11px] font-bold text-amber-700">Replace the [PLACEHOLDERS] before sending</span>
              <button type="submit" data-loading-text="Sending…" class="px-5 py-2.5 rounded-xl bg-ecar-green hover:bg-ecar-greenDark text-white text-sm font-bold">Send reply &amp; resolve</button>
            </div>
          </form>
        <?php elseif ($ticket['status'] === 'Resolved'): ?>
          <p class="text-sm text-slate-500">This ticket is resolved. Sent replies are read-only<?= $canEdit ? ' — reopen it to continue the conversation' : '' ?>.</p>
        <?php elseif (!$canEdit): ?>
          <p class="text-sm text-slate-500">Your role has read-only access to enquiries.</p>
        <?php else: ?>
          <p class="text-sm text-slate-500">This ticket is assigned to <strong><?= e($ticket['assignee_name']) ?></strong>. Only the assignee can reply.</p>
        <?php endif; ?>
      </div>
    <?php endif; ?>
  </section>
</div>
