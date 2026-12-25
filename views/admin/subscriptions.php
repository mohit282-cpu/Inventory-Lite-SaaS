<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-zinc-950">Subscriptions Tracker</h1>
    <p class="text-sm text-zinc-600">Monitor trial, active, expiring &amp; suspended tenant plans and extend renewals in one click.</p>
  </div>
  <a href="<?= url('/admin/export/tenants') ?>" class="btn btn-secondary btn-sm">
    <i data-lucide="download" class="w-4 h-4"></i> Export Tenants CSV
  </a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mb-5">
  <div class="card p-4"><div class="text-xs font-semibold uppercase text-zinc-500">Active</div><div class="mt-1.5 text-2xl font-bold text-emerald-700 tabular-nums"><?= (int) $counts['active'] ?></div></div>
  <div class="card p-4"><div class="text-xs font-semibold uppercase text-zinc-500">On Trial</div><div class="mt-1.5 text-2xl font-bold text-zinc-950 tabular-nums"><?= (int) $counts['trial'] ?></div></div>
  <div class="card p-4"><div class="text-xs font-semibold uppercase text-zinc-500">Expiring (&le; 7 Days)</div><div class="mt-1.5 text-2xl font-bold text-amber-700 tabular-nums"><?= (int) $counts['expiring'] ?></div></div>
  <div class="card p-4"><div class="text-xs font-semibold uppercase text-zinc-500">Suspended / Past Due</div><div class="mt-1.5 text-2xl font-bold text-red-700 tabular-nums"><?= (int) $counts['problem'] ?></div></div>
</div>

<div class="flex flex-wrap gap-1.5 mb-4">
  <?php foreach (['' => 'All', 'active' => 'Active', 'trial' => 'Trial', 'past_due' => 'Past Due', 'suspended' => 'Suspended'] as $k => $lbl): ?>
    <a href="<?= url('/admin/subscriptions' . ($k ? '?status=' . $k : '')) ?>" class="btn btn-sm <?= ($filterStatus ?? '') === $k ? 'btn-primary' : 'btn-secondary' ?>"><?= e($lbl) ?></a>
  <?php endforeach; ?>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr><th>Tenant</th><th>Plan</th><th>Cycle</th><th class="text-right">Amount</th><th>Expires</th><th>Status</th><th class="text-right">Quick Actions</th></tr>
      </thead>
      <tbody>
        <?php if (empty($subs)): ?>
          <tr><td colspan="7" class="text-center text-zinc-500 py-10">No subscriptions found.</td></tr>
        <?php else: foreach ($subs as $s): ?>
          <?php
            $daysLeft = (int) floor((strtotime($s['ends_at']) - strtotime(date('Y-m-d'))) / 86400);
            $bCls = match ($s['status']) {
                'active' => 'badge-green',
                'trial' => 'badge-blue',
                'past_due', 'suspended', 'cancelled' => 'badge-red',
                default => 'badge-slate',
            };
          ?>
          <tr>
            <td class="font-semibold"><a href="<?= url('/admin/tenants/' . $s['business_id']) ?>" class="text-zinc-950 underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900"><?= e($s['business_name']) ?></a></td>
            <td class="font-medium"><?= e($s['plan_name']) ?></td>
            <td class="capitalize text-xs text-zinc-600"><?= e($s['billing_cycle']) ?></td>
            <td class="text-right font-semibold tabular-nums"><?= e(money($s['amount'], 'NPR')) ?></td>
            <td class="text-xs whitespace-nowrap">
              <?= e($s['ends_at']) ?>
              <span class="block text-xs <?= $daysLeft <= 7 ? 'text-amber-700 font-semibold' : 'text-zinc-500' ?>">
                <?= $daysLeft >= 0 ? "{$daysLeft} day(s) left" : abs($daysLeft) . ' day(s) overdue' ?>
              </span>
            </td>
            <td><span class="badge <?= $bCls ?> uppercase"><?= e($s['status']) ?></span></td>
            <td class="text-right whitespace-nowrap space-x-1">
              <form method="POST" action="<?= url('/admin/subscriptions/' . $s['id'] . '/extend') ?>" class="inline">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="days" value="30">
                <button type="submit" class="btn btn-secondary btn-sm">+30d</button>
              </form>
              <form method="POST" action="<?= url('/admin/subscriptions/' . $s['id'] . '/extend') ?>" class="inline">
                <?= \App\Core\Csrf::field() ?>
                <input type="hidden" name="days" value="365">
                <button type="submit" class="btn btn-secondary btn-sm">+1yr</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
