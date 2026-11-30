<?php if (!empty($_SESSION['staff']) && ($_SESSION['staff']['role'] ?? '') === 'staff'): ?>
  <?php
    $staffUser = $_SESSION['staff'];
    $actingCust = $_SESSION['acting_customer'] ?? null;
  ?>
  <div class="bg-[#0B2E22] text-white border-b border-emerald-500/30 px-4 py-2 text-xs">
    <div class="max-w-[1440px] mx-auto flex flex-wrap items-center justify-between gap-2">
      <div class="flex flex-wrap items-center gap-2.5">
        <span class="px-2 py-0.5 rounded bg-emerald-500/20 border border-emerald-400/40 text-emerald-300 font-mono text-[10px] font-bold uppercase tracking-wider">
          Call Centre Mode
        </span>
        <span class="text-slate-200">
          Staff: <strong class="text-white"><?= htmlspecialchars($staffUser['full_name'] ?? 'Staff') ?></strong>
        </span>
        <span class="text-white/30">|</span>
        <?php if (!empty($actingCust)): ?>
          <span class="text-emerald-200">
            Booking for: <strong class="text-white"><?= htmlspecialchars($actingCust['full_name'] ?? 'Customer') ?></strong>
            (<?= htmlspecialchars($actingCust['email'] ?? ($actingCust['phone'] ?? '')) ?>)
          </span>
        <?php else: ?>
          <span class="text-amber-200 font-semibold">No caller selected yet</span>
        <?php endif; ?>
      </div>

      <div class="flex items-center gap-2">
        <a
          href="admin.php"
          class="px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 text-emerald-100 font-bold text-[11px] transition"
        >
          Back Office
        </a>
        <a
          href="call-centre.php"
          class="px-3 py-1 rounded-full bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-[11px] transition"
        >
          <?= !empty($actingCust) ? 'Switch Customer' : 'Open Call Centre Desk →' ?>
        </a>
        <a
          href="login.php?action=logout&amp;redirect=hero-ev.php"
          class="px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 text-slate-200 font-bold text-[11px] transition"
        >
          Sign Out
        </a>
      </div>
    </div>
  </div>
<?php endif; ?>
