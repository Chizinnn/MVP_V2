<?php
$f = $view['filters'];
$old = $oldForms['staff_create'] ?? [];
$sc = $view['statusCounts'];
$matrixSections = array_diff_key($allSections, ['dashboard' => true]);
$inputCls = 'w-full h-10 px-3 rounded-xl border border-slate-300 bg-slate-50 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:bg-white';
?>

<section class="grid grid-cols-1 sm:grid-cols-3 gap-4">
  <?php foreach (['Active' => 'bg-emerald-50 text-emerald-800', 'Suspended' => 'bg-rose-50 text-rose-800', 'Deactivated' => 'bg-slate-100 text-slate-700'] as $st => $cls): ?>
    <a data-animate="card" href="<?= e(adminUrl(['section' => 'staff', 'status' => $f['status'] === $st ? '' : $st])) ?>" class="admin-card rounded-2xl bg-white border <?= $f['status'] === $st ? 'border-emerald-500 ring-2 ring-emerald-100' : 'border-black/5' ?> p-5 shadow-sm flex items-center justify-between">
      <div><p class="text-xs font-bold uppercase tracking-wider text-slate-500"><?= e($st) ?> accounts</p><p class="font-serif text-3xl font-bold text-slate-900 mt-1" data-count="<?= (int)($sc[$st] ?? 0) ?>"><?= (int)($sc[$st] ?? 0) ?></p></div>
      <span class="px-3 py-1 rounded-full text-xs font-bold <?= $cls ?>"><?= $st === 'Active' ? 'Can sign in' : 'Sign-in blocked' ?></span>
    </a>
  <?php endforeach; ?>
</section>

<div class="grid grid-cols-1 xl:grid-cols-3 gap-6 items-start">
  <!-- Staff list -->
  <section data-animate="card" class="xl:col-span-2 rounded-2xl bg-white border border-black/5 shadow-sm overflow-hidden">
    <div class="p-4 border-b border-slate-100">
      <form method="GET" action="admin.php" class="grid grid-cols-1 md:grid-cols-12 gap-3">
        <input type="hidden" name="section" value="staff"><input type="hidden" name="status" value="<?= e($f['status']) ?>">
        <input type="text" name="q" value="<?= e($f['q']) ?>" placeholder="Search name or email" class="md:col-span-7 <?= $inputCls ?>">
        <select name="role" class="js-autosubmit md:col-span-3 <?= $inputCls ?>">
          <option value="">All roles</option>
          <?php foreach ($roles as $code => $role): ?><option value="<?= e($code) ?>" <?= $f['role'] === $code ? 'selected' : '' ?>><?= e($role['label']) ?></option><?php endforeach; ?>
        </select>
        <button type="submit" class="md:col-span-2 h-10 rounded-xl bg-ecar-ink text-white text-sm font-bold">Filter</button>
      </form>
    </div>
    <div class="overflow-x-auto">
      <table class="w-full text-left text-sm">
        <thead class="bg-slate-50 text-[10px] font-mono uppercase tracking-wider text-slate-500"><tr><th class="px-5 py-3">Staff member</th><th class="px-5 py-3">Role</th><th class="px-5 py-3">Status</th><th class="px-5 py-3">Last sign-in</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
          <?php foreach ($view['accounts'] as $a): ?>
            <?php $isSelf = (int)$a['id'] === (int)$staff['id']; ?>
            <tr data-animate="row" class="hover:bg-slate-50 <?= $a['account_status'] !== 'Active' ? 'opacity-75' : '' ?>">
              <td class="px-5 py-3">
                <div class="flex items-center gap-3">
                  <span class="w-10 h-10 rounded-full <?= $a['account_status'] === 'Active' ? 'bg-ecar-forest' : 'bg-slate-400' ?> text-white text-xs font-extrabold flex items-center justify-center"><?= e(initials($a['full_name'])) ?></span>
                  <div><p class="font-bold text-slate-900"><?= e($a['full_name']) ?><?= $isSelf ? ' <span class="text-[10px] font-mono text-emerald-700">(you)</span>' : '' ?></p><p class="text-xs text-slate-500"><?= e($a['email']) ?></p></div>
                </div>
              </td>
              <td class="px-5 py-3">
                <?php if ($isSelf): ?>
                  <span class="text-xs font-bold text-slate-700"><?= e($a['role_label'] ?? $a['staff_role']) ?></span>
                <?php else: ?>
                  <form method="POST" action="admin.php?section=staff" class="js-guarded-form">
                    <?= csrfField() ?><?= returnField() ?><input type="hidden" name="action" value="staff_update"><input type="hidden" name="user_id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="field" value="staff_role">
                    <select name="value" class="js-status-select h-8 px-2 rounded-lg border border-slate-300 bg-white text-xs font-bold" data-original="<?= e($a['staff_role']) ?>" data-confirm="<?= e('Change the role of ' . $a['full_name'] . '? Their access changes on their next page load.') ?>">
                      <?php foreach ($roles as $code => $role): ?><option value="<?= e($code) ?>" <?= $a['staff_role'] === $code ? 'selected' : '' ?>><?= e($role['label']) ?></option><?php endforeach; ?>
                    </select>
                  </form>
                <?php endif; ?>
              </td>
              <td class="px-5 py-3">
                <?php if ($isSelf): ?>
                  <?= statusBadge($a['account_status']) ?>
                <?php else: ?>
                  <form method="POST" action="admin.php?section=staff" class="js-guarded-form">
                    <?= csrfField() ?><?= returnField() ?><input type="hidden" name="action" value="staff_update"><input type="hidden" name="user_id" value="<?= (int)$a['id'] ?>"><input type="hidden" name="field" value="account_status">
                    <select name="value" class="js-status-select h-8 px-2 rounded-lg border border-slate-300 bg-white text-xs font-bold" data-original="<?= e($a['account_status']) ?>" data-confirm="<?= e('Change account status for ' . $a['full_name'] . '? Suspended or deactivated staff are signed out and cannot sign in.') ?>">
                      <?php foreach (['Active', 'Suspended', 'Deactivated'] as $st): ?><option <?= $a['account_status'] === $st ? 'selected' : '' ?>><?= $st ?></option><?php endforeach; ?>
                    </select>
                  </form>
                <?php endif; ?>
              </td>
              <td class="px-5 py-3 text-xs font-mono text-slate-500"><?= e($a['last_login_at'] ? shortDateTime($a['last_login_at']) : 'Never') ?></td>
            </tr>
          <?php endforeach; ?>
          <?php if (empty($view['accounts'])): ?><tr><td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">No staff match these filters.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </section>

  <!-- Create account -->
  <section data-animate="card" class="rounded-2xl bg-white border border-black/5 p-6 shadow-sm space-y-4">
    <div><p class="text-[11px] font-mono uppercase tracking-[0.2em] text-emerald-700 font-bold">New staff member</p><h3 class="text-lg font-extrabold text-slate-900">Create staff account</h3>
      <p class="text-xs text-slate-500 mt-1">A temporary password is generated and emailed (simulated). They must change it at first sign-in.</p></div>
    <form method="POST" action="admin.php?section=staff" class="js-guarded-form space-y-3">
      <?= csrfField() ?><?= returnField(adminUrl(['section' => 'staff'])) ?><input type="hidden" name="action" value="staff_create">
      <div><label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Full name *</label><input name="full_name" required value="<?= e($old['full_name'] ?? '') ?>" class="<?= $inputCls ?>"></div>
      <div><label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Work email *</label><input type="email" name="email" required value="<?= e($old['email'] ?? '') ?>" placeholder="name@ecar.co.uk" class="<?= $inputCls ?>"></div>
      <div><label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Phone</label><input name="phone" value="<?= e($old['phone'] ?? '') ?>" class="<?= $inputCls ?>"></div>
      <div><label class="block text-[11px] font-bold uppercase tracking-wider text-slate-500 mb-1">Role *</label>
        <select name="staff_role" required class="js-role-picker <?= $inputCls ?>">
          <?php foreach ($roles as $code => $role): ?><option value="<?= e($code) ?>" data-desc="<?= e($role['description']) ?>" <?= ($old['staff_role'] ?? 'call_centre') === $code ? 'selected' : '' ?>><?= e($role['label']) ?></option><?php endforeach; ?>
        </select>
        <p class="js-role-desc text-[11px] text-slate-500 mt-1"></p>
      </div>
      <button type="submit" data-loading-text="Creating…" class="w-full h-11 rounded-xl bg-ecar-green hover:bg-ecar-greenDark text-white text-sm font-bold">Create account &amp; send login</button>
    </form>
  </section>
</div>

<!-- Permission matrix -->
<section data-animate="card" class="rounded-2xl bg-white border border-black/5 shadow-sm overflow-hidden">
  <div class="px-6 py-4 border-b border-slate-100"><h3 class="text-lg font-extrabold text-slate-900">Role access matrix</h3><p class="text-xs text-slate-500">Staff can only open the areas allowed by their role (from <code class="font-mono">role_permissions</code>). Overview is available to every role.</p></div>
  <div class="overflow-x-auto">
    <table class="w-full text-sm text-center">
      <thead class="bg-slate-50 text-[10px] font-mono uppercase tracking-wider text-slate-500">
        <tr><th class="px-4 py-3 text-left">Role</th><?php foreach ($matrixSections as $meta): ?><th class="px-3 py-3"><?= e($meta['label']) ?></th><?php endforeach; ?></tr>
      </thead>
      <tbody class="divide-y divide-slate-100">
        <?php foreach ($roles as $code => $role): ?>
          <tr data-animate="row" class="<?= $code === $staffRole ? 'bg-ecar-mint/50' : '' ?>">
            <td class="px-4 py-3 text-left"><p class="font-bold text-slate-900"><?= e($role['label']) ?></p><p class="text-[11px] text-slate-400"><?= e($role['description']) ?></p></td>
            <?php foreach (array_keys($matrixSections) as $sec): ?>
              <?php $p = $view['matrix'][$code][$sec] ?? null; ?>
              <td class="px-3 py-3">
                <?php if ($p === true): ?><span class="inline-flex w-7 h-7 rounded-full bg-emerald-100 text-emerald-700 items-center justify-center font-bold" title="Full access">✓</span>
                <?php elseif ($p === false): ?><span class="inline-flex px-2 h-7 rounded-full bg-sky-50 text-sky-700 items-center justify-center text-[10px] font-mono font-bold" title="Read-only">VIEW</span>
                <?php else: ?><span class="text-slate-300">—</span><?php endif; ?>
              </td>
            <?php endforeach; ?>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
