<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Store Assets</h1>
    <p class="text-sm text-slate-500">Track POS printers, scanners, furniture, and fixed equipment.</p>
  </div>
  <button type="button" data-modal-open="addAssetModal" class="btn btn-primary btn-sm">
    <i data-lucide="plus" class="w-4 h-4"></i> Add Asset
  </button>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr><th>Asset Name</th><th>Serial #</th><th>Category</th><th>Purchase Date</th><th class="text-right">Cost</th><th>Status</th></tr>
      </thead>
      <tbody>
        <?php if (empty($assets)): ?>
          <tr><td colspan="6" class="text-center text-slate-400 py-10">No assets recorded yet.</td></tr>
        <?php else: ?>
          <?php foreach ($assets as $a): ?>
            <tr>
              <td class="font-semibold text-slate-900"><?= e($a['name']) ?></td>
              <td class="font-mono text-xs text-slate-500"><?= e($a['serial_number'] ?? '—') ?></td>
              <td><span class="badge badge-slate"><?= e($a['category'] ?? 'General') ?></span></td>
              <td class="text-xs text-slate-500"><?= $a['purchase_date'] ? e(bs_date($a['purchase_date'])) : '—' ?></td>
              <td class="text-right font-semibold"><?= e(money($a['cost'], $cur)) ?></td>
              <td><span class="badge <?= $a['status'] === 'ACTIVE' ? 'badge-green' : 'badge-amber' ?>"><?= e($a['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div id="addAssetModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Add Store Asset</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/assets') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div><label class="label">Asset Name *</label><input type="text" name="name" required class="input" placeholder="e.g. Thermal Printer 80mm"></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Serial Number</label><input type="text" name="serial_number" class="input"></div>
        <div><label class="label">Category</label><input type="text" name="category" value="Equipment" class="input"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Cost (NPR) *</label><input type="number" step="0.01" min="0" name="cost" required class="input"></div>
        <div><label class="label">Purchase Date</label><input type="date" name="purchase_date" value="<?= date('Y-m-d') ?>" class="input"></div>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Asset</button>
      </div>
    </form>
  </div>
</div>
