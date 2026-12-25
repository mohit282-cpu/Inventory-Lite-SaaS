<?php
$result = $result ?? ['rows' => [], 'total' => 0, 'page' => 1, 'per_page' => 25, 'total_pages' => 1, 'has_prev' => false, 'has_next' => false];
$filters = $filters ?? ['q' => '', 'action' => '', 'page' => 1];
$actions = $actions ?? [];

$baseFilters = array_filter([
    'q' => $filters['q'],
    'action' => $filters['action'],
], fn($value) => $value !== '');
$pageUrl = fn(int $page): string => url('/admin/actions?' . http_build_query($baseFilters + ['page' => $page]));

$start = ((int) $result['page'] - 1) * (int) $result['per_page'] + 1;
$end = min($start + (int) $result['per_page'] - 1, (int) $result['total']);
?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500 mb-0.5">Platform Admin</div>
    <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Audit Trail</h1>
    <p class="text-sm text-slate-500">Every cross-tenant admin action, with actor and target.</p>
  </div>
  <span class="badge badge-blue self-start sm:self-center"><?= (int) $result['total'] ?> events</span>
</div>

<!-- Filters -->
<form method="GET" action="<?= url('/admin/actions') ?>" class="card p-4 mb-5">
  <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-3">
    <div>
      <label class="label" for="q">Search</label>
      <input type="text" id="q" name="q" value="<?= e($filters['q']) ?>" placeholder="Actor, target or type" class="input">
    </div>
    <div>
      <label class="label" for="action">Action</label>
      <select id="action" name="action" class="input">
        <option value="">All actions</option>
        <?php foreach ($actions as $row): ?>
          <option value="<?= e($row['action']) ?>" <?= $filters['action'] === $row['action'] ? 'selected' : '' ?>><?= e($row['action']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="flex items-end gap-2 sm:col-span-2 lg:col-span-1">
      <button type="submit" class="btn btn-primary flex-1">
        <i data-lucide="search" class="w-4 h-4"></i> Filter
      </button>
      <a href="<?= url('/admin/actions') ?>" class="btn btn-secondary">Reset</a>
    </div>
  </div>
</form>

<!-- Actions Table -->
<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>When</th>
          <th>Actor</th>
          <th>Action</th>
          <th>Target</th>
          <th>Details</th>
          <th>IP</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($result['rows'])): ?>
          <tr>
            <td colspan="6" class="text-center text-slate-400 py-12">
              <i data-lucide="search-x" class="w-8 h-8 mx-auto mb-2 text-slate-300"></i>
              No audit events match the current filters.
            </td>
          </tr>
        <?php else: ?>
          <?php foreach ($result['rows'] as $entry): ?>
            <?php
              $details = $entry['details'] ? json_decode((string) $entry['details'], true) : null;
              $detailsText = is_array($details)
                  ? json_encode($details, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
                  : (string) ($entry['details'] ?? '');
              if (mb_strlen($detailsText) > 400) {
                  $detailsText = mb_substr($detailsText, 0, 400) . '…';
              }
            ?>
            <tr>
              <td class="text-xs text-slate-500 whitespace-nowrap">
                <?= e(date('Y-m-d H:i', strtotime((string) $entry['created_at']))) ?>
              </td>
              <td>
                <div class="text-sm font-medium text-slate-800"><?= e($entry['actor_name'] ?? 'System') ?></div>
                <div class="text-xs text-slate-500"><?= e($entry['actor_email'] ?? '—') ?></div>
              </td>
              <td><span class="badge <?= platform_action_badge((string) $entry['action']) ?>"><?= e($entry['action']) ?></span></td>
              <td class="text-sm text-slate-600">
                <span class="text-slate-400"><?= e($entry['target_type']) ?></span>
                <?php if (!empty($entry['target_id'])): ?>
                  <span class="text-slate-400">#<?= (int) $entry['target_id'] ?></span>
                <?php endif; ?>
                <?php if (!empty($entry['target_name'])): ?>
                  <div class="text-slate-800 font-medium"><?= e($entry['target_name']) ?></div>
                <?php endif; ?>
              </td>
              <td class="max-w-[22rem]">
                <?php if ($detailsText !== ''): ?>
                  <pre class="text-[11px] leading-relaxed text-slate-600 bg-slate-50 border border-slate-100 rounded p-2 overflow-x-auto"><?= e($detailsText) ?></pre>
                <?php else: ?>
                  <span class="text-slate-400">—</span>
                <?php endif; ?>
              </td>
              <td class="text-xs text-slate-500 font-mono"><?= e($entry['ip_address'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>

  <?php if ($result['total'] > 0): ?>
    <div class="px-5 py-3 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-500">
      <div>Showing <?= $start ?>–<?= $end ?> of <?= (int) $result['total'] ?> events</div>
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