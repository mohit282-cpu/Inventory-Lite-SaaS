<?php
$result = $result ?? ['rows' => [], 'total' => 0, 'page' => 1, 'per_page' => 25, 'total_pages' => 1, 'has_prev' => false, 'has_next' => false];
$filters = $filters ?? ['q' => '', 'status' => '', 'platform' => '', 'page' => 1];

$baseFilters = array_filter([
    'q' => $filters['q'],
    'status' => $filters['status'],
    'platform' => $filters['platform'],
], fn($value) => $value !== '');
$pageUrl = fn(int $page): string => url('/admin/users?' . http_build_query($baseFilters + ['page' => $page]));

$start = ((int) $result['page'] - 1) * (int) $result['per_page'] + 1;
$end = min($start + (int) $result['per_page'] - 1, (int) $result['total']);
?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-0.5">Platform Admin</div>
    <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Users</h1>
    <p class="text-sm text-slate-500">Platform accounts, access roles and workspace memberships.</p>
  </div>
  <span class="badge badge-blue self-start sm:self-center"><?= (int) $result['total'] ?> accounts</span>
</div>

<!-- Filters -->
<form method="GET" action="<?= url('/admin/users') ?>" class="card p-4 mb-5">
  <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <div>
      <label class="label" for="q">Search</label>
      <input type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Name, email or phone" class="input">
    </div>
    <div>
      <label class="label" for="status">Account Status</label>
      <select id="status" name="status" class="input">
        <option value="">All statuses</option>
        <option value="ACTIVE" <?= $filters['status'] === 'ACTIVE' ? 'selected' : '' ?>>ACTIVE</option>
        <option value="BLOCKED" <?= $filters['status'] === 'BLOCKED' ? 'selected' : '' ?>>BLOCKED</option>
      </select>
    </div>
    <div>
      <label class="label" for="platform">Platform Role</label>
      <select id="platform" name="platform" class="input">
        <option value="">All roles</option>
        <option value="admin" <?= $filters['platform'] === 'admin' ? 'selected' : '' ?>>Administrator</option>
        <option value="customer" <?= $filters['platform'] === 'customer' ? 'selected' : '' ?>>Customer</option>
      </select>
    </div>
    <div class="flex items-end gap-2">
      <button type="submit" class="btn btn-primary flex-1">
        <i data-lucide="search" class="w-4 h-4"></i> Filter
      </button>
      <a href="<?= url('/admin/users') ?>" class="btn btn-secondary">Reset</a>
    </div>
  </div>
</form>

<!-- Users Table -->
<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>User</th>
          <th>Platform Role</th>
          <th>Account</th>
          <th class="text-right">Workspaces</th>
          <th>Created</th>
          <th class="text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($result['rows'])): ?>
          <tr>
            <td colspan="6" class="text-center text-slate-400 py-12">
              <i data-lucide="search-x" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
              No users match the current filters.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($result['rows'] as $row): ?>
            <?php
              $isSelf = (int) $row['id'] === (int) \App\Core\Auth::userId();
              $role = (string) $row['platform_role'];
              $status = (string) $row['account_status'];
              $roleBadge = $role === 'admin' ? 'badge-slate' : 'badge-blue';
              $statusBadge = $status === 'ACTIVE' ? 'badge-green' : 'badge-red';
              $roleFormAction = url('/admin/users/' . (int) $row['id'] . '/role');
              $statusFormAction = url('/admin/users/' . (int) $row['id'] . '/status');
            ?>
            <tr>
              <td>
                <div class="text-sm font-semibold text-slate-900"><?= e($row['name']) ?></div>
                <div class="text-xs text-slate-500"><?= e($row['email']) ?><?= $row['phone'] ? ' · ' . e($row['phone']) : '' ?></div>
              </td>
              <td><span class="badge <?= $roleBadge ?>"><?= $role === 'admin' ? 'Administrator' : 'Customer' ?></span></td>
              <td><span class="badge <?= $statusBadge ?>"><?= e($status) ?></span></td>
              <td class="text-right text-slate-600">
                <div><?= (int) $row['membership_count'] ?></div>
                <div class="text-xs text-slate-500"><?= e($row['primary_business'] ?? 'No workspace') ?></div>
              </td>
              <td class="text-xs text-slate-500 whitespace-nowrap"><?= e(date('Y-m-d', strtotime((string) $row['created_at']))) ?></td>
              <td class="text-right">
                <div class="flex items-center justify-end gap-1.5">
                  <form method="POST" action="<?= $roleFormAction ?>" class="flex items-center gap-1">
                    <?= \App\Core\Csrf::field() ?>
                    <select name="platform_role" class="input py-1 px-1.5 text-xs">
                      <option value="customer" <?= $role === 'customer' ? 'selected' : '' ?>>Customer</option>
                      <option value="admin" <?= $role === 'admin' ? 'selected' : '' ?>>Admin</option>
                    </select>
                    <button type="submit" class="btn btn-secondary btn-sm" <?= $isSelf ? 'title="You cannot change your own role"' : 'title="Update platform role"' ?>>
                      <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
                    </button>
                  </form>
                  <form method="POST" action="<?= $statusFormAction ?>">
                    <?= \App\Core\Csrf::field() ?>
                    <input type="hidden" name="status" value="<?= $status === 'ACTIVE' ? 'BLOCKED' : 'ACTIVE' ?>">
                    <button type="submit" class="btn <?= $status === 'ACTIVE' ? 'btn-secondary' : 'btn-primary' ?> btn-sm">
                      <i data-lucide="<?= $status === 'ACTIVE' ? 'ban' : 'user-check' ?>" class="w-3.5 h-3.5"></i>
                      <?= $status === 'ACTIVE' ? 'Block' : 'Unblock' ?>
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
        Showing <?= $start ?>–<?= $end ?> of <?= (int) $result['total'] ?> accounts
        <?php if ($filters['q'] !== '' || $filters['status'] !== '' || $filters['platform'] !== ''): ?>
          <span class="text-slate-400">(filtered)</span>
        <?php endif; ?>
      </div>
      <div class="flex items-center gap-2">
        <?php if ($result['has_prev']): ?>
          <a href="<?= e($pageUrl((int) $result['page'] - 1)) ?>" class="btn btn-secondary btn-sm">Previous</a>
        <?php endif; ?>
        <span>Page <?= (int) $result['page'] ?> of <?= (int) $result['total_pages'] ?></span>
        <?php if ($result['has_next']): ?>
          <a href="<?= e($pageUrl((int) $result['page'] + 1)) ?>" class="btn btn-secondary btn-sm">Next</a>
        <?php endif; ?>
      </div>
    </div>
  <?php endif; ?>
</div>