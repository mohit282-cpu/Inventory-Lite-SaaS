<?php
$stats = $stats ?? [];
$status = $stats['status'] ?? [];
$plans = $stats['plans'] ?? [];
$planTotal = array_sum($plans);
$statusTotal = array_sum($status);
?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-0.5">Platform Admin</div>
    <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Platform Overview</h1>
    <p class="text-sm text-slate-500">Monitor workspaces, subscriptions and platform activity across all tenants.</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="<?= url('/admin/tenants') ?>" class="btn btn-secondary btn-sm">
      <i data-lucide="building-2" class="w-4 h-4"></i> Manage Tenants
    </a>
    <a href="<?= url('/admin/users') ?>" class="btn btn-primary btn-sm">
      <i data-lucide="users" class="w-4 h-4"></i> Manage Users
    </a>
  </div>
</div>

<!-- KPI Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 mb-5">
  <div class="card p-5">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Workspaces</span>
      <span class="w-8 h-8 rounded-lg bg-zinc-100 text-zinc-700 flex items-center justify-center"><i data-lucide="building-2" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-2.5 text-2xl font-bold text-slate-900"><?= (int) $stats['businesses'] ?></div>
    <div class="mt-1 text-xs text-slate-500">
      <span class="text-green-700 font-semibold"><?= (int) $status['active'] ?> active</span>
      <span class="mx-1">·</span>
      <span class="text-amber-700 font-semibold"><?= (int) $status['trial'] ?> trial</span>
      <span class="mx-1">·</span>
      <span class="text-red-600 font-semibold"><?= (int) $stats['suspended'] ?> suspended</span>
    </div>
  </div>

  <div class="card p-5">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">MRR</span>
      <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center"><i data-lucide="circle-dollar-sign" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-2.5 text-2xl font-bold text-slate-900"><?= e(money($stats['mrr'])) ?></div>
    <div class="mt-1 text-xs text-slate-500">Monthly recurring across active &amp; trial plans</div>
  </div>

  <div class="card p-5">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Registered Users</span>
      <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center"><i data-lucide="users" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-2.5 text-2xl font-bold text-slate-900"><?= (int) $stats['users'] ?></div>
    <div class="mt-1 text-xs text-slate-500"><?= (int) $stats['new_businesses_30d'] ?> new workspaces in the last 30 days</div>
  </div>

  <div class="card p-5">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">Platform Actions Today</span>
      <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center"><i data-lucide="scroll-text" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-2.5 text-2xl font-bold text-slate-900"><?= (int) $stats['actions_today'] ?></div>
    <div class="mt-1 text-xs text-slate-500">Tenant and user management changes</div>
  </div>
</div>

<!-- Plans + Health -->
<div class="grid lg:grid-cols-2 gap-6 mb-6">
  <div class="card p-5">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h2 class="font-semibold text-slate-900">Plan Distribution</h2>
        <p class="text-xs text-slate-500">Subscriptions by plan</p>
      </div>
      <span class="badge badge-slate"><?= (int) $statusTotal ?> total</span>
    </div>
    <?php if ($planTotal <= 0): ?>
      <div class="py-8 text-center text-sm text-slate-400">No subscriptions yet.</div>
    <?php else: ?>
      <div class="space-y-4">
        <?php foreach ($plans as $key => $count): ?>
          <?php
            $plan = \App\Services\PlatformService::PLANS[$key] ?? null;
            if (!$plan) continue;
            $pct = $planTotal > 0 ? round(($count / $planTotal) * 100, 1) : 0;
          ?>
          <div>
            <div class="flex items-center justify-between gap-2 text-sm mb-1.5">
              <span class="font-medium text-slate-800"><?= e($plan['name']) ?></span>
              <span class="text-slate-500">
                <?= (int) $count ?> tenant(s)
                <?php if ((float) $plan['price'] > 0): ?>
                  <span class="text-slate-400">· <?= e(money($plan['price'])) ?>/mo</span>
                <?php else: ?>
                  <span class="text-slate-400">· free trial</span>
                <?php endif; ?>
              </span>
            </div>
            <div class="h-2 rounded-full bg-slate-100 overflow-hidden">
              <div class="h-full rounded-full <?= $key === 'trial' ? 'bg-slate-400' : 'bg-blue-600' ?>" style="width: <?= e($pct) ?>%"></div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="card p-5">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h2 class="font-semibold text-slate-900">Subscription Health</h2>
        <p class="text-xs text-slate-500">Billing state across the platform</p>
      </div>
      <span class="badge <?= (int) $stats['suspended'] > 0 ? 'badge-amber' : 'badge-green' ?>">
        <?= (int) $stats['suspended'] > 0 ? (int) $stats['suspended'] . ' need attention' : 'All healthy' ?>
      </span>
    </div>
    <div class="grid grid-cols-2 gap-3">
      <?php
      $statusMeta = [
          'trial' => ['Trial', 'badge-slate'],
          'active' => ['Active', 'badge-green'],
          'past_due' => ['Past Due', 'badge-amber'],
          'suspended' => ['Suspended', 'badge-red'],
          'cancelled' => ['Cancelled', 'badge-slate'],
      ];
      foreach ($statusMeta as $key => [$label, $badge]): ?>
        <div class="rounded-lg border border-slate-200 p-3">
          <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500"><?= e($label) ?></div>
          <div class="mt-1 text-xl font-bold text-slate-900"><?= (int) $status[$key] ?></div>
        </div>
      <?php endforeach; ?>
    </div>
    <?php if ((int) $stats['suspended'] > 0): ?>
      <a href="<?= url('/admin/tenants?status=suspended') ?>" class="mt-4 flex items-center justify-between gap-2 rounded-lg bg-amber-50 border border-amber-200 px-3 py-2.5 text-xs font-semibold text-amber-900 hover:bg-amber-100">
        <span>Review suspended or past-due tenants</span>
        <span>&rarr;</span>
      </a>
    <?php endif; ?>
  </div>
</div>

<!-- Recent Actions + Attention -->
<div class="grid lg:grid-cols-3 gap-6">
  <div class="card lg:col-span-2 overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
      <div>
        <h2 class="font-semibold text-slate-900">Recent Platform Activity</h2>
        <p class="text-xs text-slate-500">Latest admin actions across the platform</p>
      </div>
      <a href="<?= url('/admin/actions') ?>" class="text-xs text-zinc-900 font-semibold underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900">View audit trail</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>When</th>
            <th>Actor</th>
            <th>Action</th>
            <th>Target</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentActions)): ?>
            <tr><td colspan="4" class="text-center text-slate-400 py-8">No platform actions recorded yet.</td></tr>
          <?php else: ?>
            <?php foreach ($recentActions as $action): ?>
              <tr>
                <td class="text-xs text-slate-500 whitespace-nowrap"><?= e(date('Y-m-d H:i', strtotime((string) $action['created_at']))) ?></td>
                <td class="text-sm font-medium text-slate-800"><?= e($action['actor_name'] ?? 'System') ?></td>
                <td><span class="badge badge-blue"><?= e($action['action']) ?></span></td>
                <td class="text-sm text-slate-600">
                  <span class="text-slate-400"><?= e($action['target_type']) ?></span>
                  <?php if (!empty($action['target_name'])): ?>
                    · <span class="font-medium text-slate-800"><?= e($action['target_name']) ?></span>
                  <?php endif; ?>
                </td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
      <h2 class="font-semibold text-slate-900">Needs Attention</h2>
      <p class="text-xs text-slate-500">Suspended or past-due workspaces</p>
    </div>
    <?php if (empty($attention)): ?>
      <div class="p-6 flex flex-col items-center justify-center text-center py-10 text-slate-500">
        <i data-lucide="check-circle-2" class="w-8 h-8 text-green-500 mb-2"></i>
        <p class="text-sm font-medium text-green-700">No tenants need attention.</p>
      </div>
    <?php else: ?>
      <div class="divide-y divide-slate-100">
        <?php foreach ($attention as $tenant): ?>
          <a href="<?= url('/admin/tenants/' . (int) $tenant['id']) ?>" class="px-5 py-3 flex items-center justify-between gap-2 hover:bg-slate-50">
            <div class="min-w-0">
              <div class="text-sm font-semibold text-slate-900 truncate"><?= e($tenant['name']) ?></div>
              <div class="text-xs text-slate-500"><?= e(\App\Services\PlatformService::planLabel((string) $tenant['plan'])) ?> · <?= e(money((float) $tenant['price_npr'])) ?>/mo</div>
            </div>
            <span class="badge <?= $tenant['status'] === 'suspended' ? 'badge-red' : 'badge-amber' ?> shrink-0"><?= e($tenant['status']) ?></span>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>