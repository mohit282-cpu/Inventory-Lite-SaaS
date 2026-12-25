<?php
$result = $result ?? ['rows' => [], 'total' => 0, 'page' => 1, 'per_page' => 25, 'total_pages' => 1, 'has_prev' => false, 'has_next' => false];
$filters = $filters ?? ['q' => '', 'plan' => '', 'status' => '', 'page' => 1];
$plans = $plans ?? \App\Services\PlatformService::PLANS;
$statuses = $statuses ?? \App\Services\PlatformService::STATUSES;

$baseFilters = array_filter([
    'q' => $filters['q'],
    'plan' => $filters['plan'],
    'status' => $filters['status'],
], fn($value) => $value !== '');
$pageUrl = fn(int $page): string => url('/admin/tenants?' . http_build_query($baseFilters + ['page' => $page]));

$start = (int) $result['page'] > 0 ? ((int) $result['page'] - 1) * (int) $result['per_page'] + 1 : 0;
$end = min($start + (int) $result['per_page'] - 1, (int) $result['total']);
?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-0.5">Platform Admin</div>
    <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Tenants</h1>
    <p class="text-sm text-slate-500">Every registered workspace, its plan and current health.</p>
  </div>
  <span class="badge badge-blue self-start sm:self-center"><?= (int) $result['total'] ?> workspaces</span>
</div>

<!-- Filters -->
<form method="GET" action="<?= url('/admin/tenants') ?>" class="card p-4 mb-5">
  <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <div>
      <label class="label" for="q">Search</label>
      <input type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Business, owner or email" class="input">
    </div>
    <div>
      <label class="label" for="plan">Plan</label>
      <select id="plan" name="plan" class="input">
        <option value="">All plans</option>
        <?php foreach ($plans as $key => $plan): ?>
          <option value="<?= e($key) ?>" <?= $filters['plan'] === $key ? 'selected' : '' ?>><?= e($plan['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="label" for="status">Status</label>
      <select id="status" name="status" class="input">
        <option value="">All statuses</option>
        <?php foreach ($statuses as $status): ?>
          <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e($status) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="flex items-end gap-2">
      <button type="submit" class="btn btn-primary flex-1">
        <i data-lucide="search" class="w-4 h-4"></i> Filter
      </button>
      <a href="<?= url('/admin/tenants') ?>" class="btn btn-secondary">Reset</a>
    </div>
  </div>
</form>

<!-- Tenants Table -->
<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Workspace</th>
          <th>Plan</th>
          <th>Status</th>
          <th class="text-right">MRR</th>
          <th class="text-right">Users / Sales</th>
          <th>Created</th>
          <th class="text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($result['rows'])): ?>
          <tr>
            <td colspan="7" class="text-center text-slate-400 py-12">
              <i data-lucide="search-x" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
              No tenants match the current filters.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($result['rows'] as $tenant): ?>
<?php
              $status = (string) $tenant['status'];
              $statusClass = match ($status) {
                'active' => 'badge-green',
                'trial' => 'badge-blue',
                'past_due' => 'badge-amber',
                'suspended' => 'badge-red',
                default => 'badge-slate',
              };
              $plan = $plans[$tenant['plan']] ?? ['name' => ucfirst((string) $tenant['plan'])];
              $badge = $tenant['plan'] === 'trial' ? 'badge-slate' : 'badge-blue';
            ?>
            <tr>
              <td>
                <a href="<?= url('/admin/tenants/' . (int) $tenant['id']) ?>" class="text-sm font-semibold text-slate-900 hover:text-zinc-900 underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900">
                  <?= e($tenant['name']) ?>
                </a>
                <div class="text-xs text-slate-500">Owner: <?= e($tenant['owner_name']) ?> · <?= e($tenant['owner_email']) ?></div>
              </td>
              <td><span class="badge <?= $badge ?>"><?= e($plan['name']) ?></span></td>
              <td><span class="badge <?= $statusClass ?>"><?= e($status) ?></span></td>
              <td class="text-right font-semibold text-slate-900"><?= e(money((float) $tenant['price_npr'])) ?></td>
              <td class="text-right text-slate-600">
                <div><?= (int) $tenant['user_count'] ?> users</div>
                <div class="text-xs text-slate-500"><?= (int) $tenant['sales_count'] ?> sales · <?= e(money((float) $tenant['revenue'])) ?></div>
              </td>
              <td class="text-xs text-slate-500 whitespace-nowrap"><?= e(date('Y-m-d', strtotime((string) $tenant['created_at']))) ?></td>
              <td class="text-right whitespace-nowrap">
                <div class="flex items-center justify-end gap-1.5">
                  <a href="<?= url('/admin/tenants/' . (int) $tenant['id']) ?>" class="btn btn-secondary btn-sm">View</a>
                  <form method="POST" action="<?= url('/admin/tenants/' . (int) $tenant['id'] . '/impersonate') ?>">
                    <?= \App\Core\Csrf::field() ?>
                    <button type="submit" class="btn btn-secondary btn-sm" title="Open this workspace as platform admin">
                      <i data-lucide="eye" class="w-3.5 h-3.5"></i> Open
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($result['total'] > 0): ?>
    <div class="px-5 py-3 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
      <div>
        Showing <?= $start ?>–<?= $end ?> of <?= (int) $result['total'] ?> workspaces
        <?php if ($filters['q'] !== '' || $filters['plan'] !== '' || $filters['status'] !== ''): ?>
          <span class="text-slate-400">(filtered)</span>
        <?php endif; ?>
      </div>
      <div class="flex items-center gap-2">
        <?php if ($result['has_prev']): ?>
          <a href="<?= e($pageUrl((int) $result['page'] - 1)) ?>" class="btn btn-secondary btn-sm">Previous</a>
        <?php endif; ?>
        <span class="px-2">Page <?= (int) $result['page'] ?> of <?= (int) $result['total_pages'] ?></span>
        <?php if ($result['has_next']): ?>
          <a href="<?= e($pageUrl((int) $result['page'] + 1)) ?>" class="btn btn-secondary btn-sm">Next</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>