<?php
$tenant = $tenant ?? ['business' => [], 'subscription' => [], 'members' => [], 'counts' => [], 'audit' => [], 'actions' => []];
$business = $tenant['business'];
$subscription = $tenant['subscription'];
$counts = $tenant['counts'];
$plans = $plans ?? \App\Services\PlatformService::PLANS;
$statuses = $statuses ?? \App\Services\PlatformService::STATUSES;

$statusClass = match ((string) ($subscription['status'] ?? 'trial')) {
    'active' => 'badge-green',
    'trial' => 'badge-blue',
    'past_due' => 'badge-amber',
    'suspended' => 'badge-red',
    default => 'badge-slate',
};
$planKey = (string) ($subscription['plan'] ?? 'trial');
$plan = $plans[$planKey] ?? ['name' => ucfirst($planKey), 'price' => 0, 'blurb' => ''];
$maxProducts = (int) ($subscription['max_products'] ?? 0);
?>
<div class="mb-4">
  <a href="<?= url('/admin/tenants') ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 hover:text-blue-700 mb-3">
    <i data-lucide="arrow-left" class="w-3.5 h-3.5"></i> Back to tenants
  </a>
  <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
    <div class="min-w-0">
      <div class="flex items-center gap-2.5 flex-wrap">
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight"><?= e($business['name'] ?? 'Unknown workspace') ?></h1>
        <span class="badge badge-blue"><?= e(\App\Services\PlatformService::planLabel($planKey)) ?></span>
        <span class="badge <?= $statusClass ?>"><?= e($subscription['status'] ?? 'trial') ?></span>
        <span class="badge badge-slate">#<?= (int) $business['id'] ?></span>
      </div>
      <p class="text-sm text-slate-500 mt-1">
        Owner: <?= e($business['owner_name'] ?? 'Unknown') ?> · <?= e($business['owner_email'] ?? '') ?>
        · Created <?= e($business['created_at'] ? date('Y-m-d', strtotime((string) $business['created_at'])) : '—') ?>
      </p>
    </div>
    <div class="flex items-center gap-2">
      <form method="POST" action="<?= url('/admin/tenants/' . (int) $business['id'] . '/impersonate') ?>">
        <?= \App\Core\Csrf::field() ?>
        <button type="submit" class="btn btn-secondary btn-sm">
          <i data-lucide="eye" class="w-4 h-4"></i> Open Workspace
        </button>
      </form>
    </div>
  </div>
</div>

<!-- Metrics -->
<div class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-5">
  <?php
  $metricCards = [
      ['Users', (int) ($counts['users'] ?? 0), 'users', 'bg-zinc-100 text-zinc-700'],
      ['Products', (int) ($counts['products'] ?? 0), 'package', 'bg-indigo-50 text-indigo-600'],
      ['Customers', (int) ($counts['customers'] ?? 0), 'users-round', 'bg-emerald-50 text-emerald-600'],
      ['Sales', (int) ($counts['sales'] ?? 0), 'receipt', 'bg-amber-50 text-amber-600'],
      ['Revenue', money((float) ($counts['revenue'] ?? 0)), 'circle-dollar-sign', 'bg-green-50 text-green-600'],
      ['Purchases', (int) ($counts['purchases'] ?? 0), 'shopping-bag', 'bg-purple-50 text-purple-600'],
      ['Expenses', money((float) ($counts['expenses'] ?? 0)), 'banknote', 'bg-rose-50 text-rose-600'],
      ['Invoices', (int) ($counts['invoices'] ?? 0), 'file-text', 'bg-slate-100 text-slate-600'],
  ];
  foreach ($metricCards as [$label, $value, $icon, $classes]): ?>
    <div class="card p-4">
      <div class="flex items-center justify-between">
        <span class="text-[11px] font-semibold uppercase tracking-wider text-slate-500"><?= e($label) ?></span>
        <span class="w-7 h-7 rounded-lg <?= $classes ?> flex items-center justify-center"><i data-lucide="<?= e($icon) ?>" class="w-3.5 h-3.5"></i></span>
      </div>
      <div class="mt-2 text-lg font-bold text-slate-900 truncate"><?= e((string) $value) ?></div>
    </div>
  <?php endforeach; ?>
</div>

<div class="grid lg:grid-cols-3 gap-6 mb-6">
  <!-- Business info -->
  <div class="card p-6">
    <h2 class="font-bold text-slate-900 mb-4">Business Details</h2>
    <div class="space-y-2.5 text-sm">
      <div class="flex justify-between gap-3"><span class="text-slate-500">Business ID</span><span class="font-mono">#<?= (int) $business['id'] ?></span></div>
      <div class="flex justify-between gap-3"><span class="text-slate-500">Phone</span><span><?= e($business['phone'] ?? '—') ?></span></div>
      <div class="flex justify-between gap-3"><span class="text-slate-500">Email</span><span><?= e($business['email'] ?? '—') ?></span></div>
      <div class="flex justify-between gap-3"><span class="text-slate-500">Address</span><span class="text-right"><?= e($business['address'] ?? '—') ?></span></div>
      <div class="flex justify-between gap-3"><span class="text-slate-500">Tax Type</span><span class="badge badge-slate capitalize"><?= e($business['tax_registration_type'] ?? 'NONE') ?></span></div>
      <div class="flex justify-between gap-3"><span class="text-slate-500">PAN / VAT</span><span class="font-mono"><?= e($business['pan_number'] ?? '—') ?></span></div>
      <div class="flex justify-between gap-3"><span class="text-slate-500">Currency</span><span><?= e($business['currency'] ?? 'NPR') ?></span></div>
      <div class="flex justify-between gap-3"><span class="text-slate-500">Timezone</span><span><?= e($business['timezone'] ?? 'Asia/Kathmandu') ?></span></div>
    </div>
  </div>

  <!-- Subscription -->
  <div class="card p-6">
    <div class="flex items-center justify-between mb-3">
      <h2 class="font-bold text-slate-900">Subscription</h2>
      <span class="badge badge-blue"><?= e(money((float) ($subscription['price_npr'] ?? 0))) ?>/mo</span>
    </div>
    <div class="space-y-2.5 text-sm">
      <div class="flex justify-between gap-3"><span class="text-slate-500">Plan</span><span class="font-medium"><?= e($plan['name']) ?></span></div>
      <div class="flex justify-between gap-3"><span class="text-slate-500">Status</span><span class="badge <?= $statusClass ?>"><?= e($subscription['status'] ?? 'trial') ?></span></div>
      <div class="flex justify-between gap-3"><span class="text-slate-500">Payment</span><span class="capitalize"><?= e($subscription['payment_status'] ?? 'unpaid') ?></span></div>
      <div class="flex justify-between gap-3"><span class="text-slate-500">Max users</span><span><?= (int) ($subscription['max_users'] ?? 1) ?></span></div>
      <div class="flex justify-between gap-3"><span class="text-slate-500">Max products</span><span><?= $maxProducts === 0 ? 'Unlimited' : (int) $subscription['max_products'] ?></span></div>
      <div class="flex justify-between gap-3"><span class="text-slate-500">Trial ends</span><span><?= !empty($subscription['trial_ends_at']) ? e(date('Y-m-d', strtotime((string) $subscription['trial_ends_at']))) : '—' ?></span></div>
      <div class="flex justify-between gap-3"><span class="text-slate-500">Period</span><span>
        <?= !empty($subscription['current_period_start']) ? e(date('Y-m-d', strtotime((string) $subscription['current_period_start']))) : '—' ?>
        →
        <?= !empty($subscription['current_period_end']) ? e(date('Y-m-d', strtotime((string) $subscription['current_period_end']))) : '—' ?>
      </span></div>
    </div>
    <p class="mt-4 text-xs text-slate-500"><?= e($plan['blurb'] ?? '') ?></p>
  </div>

  <!-- Update form -->
  <div class="card p-6">
    <h2 class="font-bold text-slate-900 mb-1">Update Subscription</h2>
    <p class="text-xs text-slate-500 mb-4">Change plan, billing status or seat limits.</p>
    <form method="POST" action="<?= url('/admin/tenants/' . (int) $business['id'] . '/subscription') ?>" class="space-y-3">
      <?= \App\Core\Csrf::field() ?>
      <div>
        <label class="label" for="plan">Plan</label>
        <select id="plan" name="plan" class="input">
          <?php foreach ($plans as $key => $item): ?>
            <option value="<?= e($key) ?>" <?= $planKey === $key ? 'selected' : '' ?>>
              <?= e($item['name']) ?> — <?= e((float) $item['price'] > 0 ? money((float) $item['price']) : 'Free trial') ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>
      <div>
        <label class="label" for="status">Status</label>
        <select id="status" name="status" class="input">
          <?php foreach ($statuses as $status): ?>
            <option value="<?= e($status) ?>" <?= ($subscription['status'] ?? '') === $status ? 'selected' : '' ?>><?= e($status) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label" for="max_users">Max Users</label>
          <input type="number" id="max_users" name="max_users" min="1" max="1000" value="<?= (int) ($subscription['max_users'] ?? 1) ?>" class="input">
        </div>
        <div>
          <label class="label" for="max_products">Max Products</label>
          <input type="number" id="max_products" name="max_products" min="0" max="1000000" value="<?= (int) ($subscription['max_products'] ?? 0) ?>" class="input">
        </div>
      </div>
      <p class="text-[11px] text-slate-500">Leave Max Products at 0 for unlimited catalog.</p>
      <button type="submit" class="btn btn-primary w-full">Save Subscription</button>
    </form>
  </div>
</div>

<!-- Members -->
<div class="card overflow-hidden mb-6">
  <div class="px-5 py-4 border-b border-slate-100">
    <h2 class="font-semibold text-slate-900">Team Members</h2>
    <p class="text-xs text-slate-500">Users with access to this workspace.</p>
  </div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Email</th>
          <th>Role</th>
          <th>Account</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($tenant['members'])): ?>
          <tr><td colspan="4" class="text-center text-slate-400 py-8">No members found.</td></tr>
        <?php else: ?>
          <?php foreach ($tenant['members'] as $member): ?>
            <tr>
              <td class="text-sm font-medium text-slate-900"><?= e($member['name']) ?></td>
              <td class="text-sm text-slate-600"><?= e($member['email']) ?></td>
              <td><span class="badge badge-blue capitalize"><?= e($member['role']) ?></span></td>
              <td><span class="badge <?= $member['account_status'] === 'ACTIVE' ? 'badge-green' : 'badge-red' ?>"><?= e($member['account_status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Audit / Actions -->
<div class="grid lg:grid-cols-2 gap-6">
  <div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
      <h2 class="font-semibold text-slate-900">Tenant Audit Log</h2>
      <p class="text-xs text-slate-500">Recent in-workspace activity</p>
    </div>
    <div class="divide-y divide-slate-100">
      <?php if (empty($tenant['audit'])): ?>
        <div class="p-6 text-center text-sm text-slate-400">No tenant activity recorded.</div>
      <?php else: ?>
        <?php foreach ($tenant['audit'] as $entry): ?>
          <div class="px-5 py-3">
            <div class="flex items-center justify-between gap-2">
              <span class="text-sm font-semibold text-slate-800"><?= e($entry['entity_type']) ?> · <?= e($entry['action']) ?></span>
              <span class="text-[11px] text-slate-400"><?= e(date('Y-m-d H:i', strtotime((string) $entry['created_at']))) ?></span>
            </div>
            <div class="text-xs text-slate-500 mt-0.5">
              <?= e($entry['performed_by_name'] ?? 'System') ?>
              <?php if (!empty($entry['entity_number'])): ?> · <span class="font-mono"><?= e($entry['entity_number']) ?></span><?php endif; ?>
            </div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>

  <div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100">
      <h2 class="font-semibold text-slate-900">Platform Actions</h2>
      <p class="text-xs text-slate-500">Admin changes affecting this workspace</p>
    </div>
    <div class="divide-y divide-slate-100">
      <?php if (empty($tenant['actions'])): ?>
        <div class="p-6 text-center text-sm text-slate-400">No platform actions for this tenant.</div>
      <?php else: ?>
        <?php foreach ($tenant['actions'] as $entry): ?>
          <div class="px-5 py-3">
            <div class="flex items-center justify-between gap-2">
              <span class="badge badge-blue"><?= e($entry['action']) ?></span>
              <span class="text-[11px] text-slate-400"><?= e(date('Y-m-d H:i', strtotime((string) $entry['created_at']))) ?></span>
            </div>
            <div class="text-xs text-slate-500 mt-1"><?= e($entry['actor_name'] ?? 'System') ?></div>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>