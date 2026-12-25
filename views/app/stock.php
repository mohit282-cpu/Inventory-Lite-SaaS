<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Stock Management</h1>
    <p class="text-sm text-slate-500">Atomic stock in/out/adjustment with immutable audit trail.</p>
  </div>
  <button type="button" data-modal-open="stockAdjustModal" class="btn btn-primary btn-sm">
    <i data-lucide="arrow-up-down" class="w-4 h-4"></i> Adjust Stock
  </button>
</div>

<div class="card overflow-hidden">
  <div class="px-5 py-3.5 border-b border-slate-100 font-semibold text-slate-900">Immutable Stock Movement Log</div>
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Date (BS)</th>
          <th>Product</th>
          <th>Type</th>
          <th class="text-right">Previous</th>
          <th class="text-right">Change</th>
          <th class="text-right">New Stock</th>
          <th>Reason</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($movements)): ?>
          <tr><td colspan="7" class="text-center text-slate-400 py-10">No stock movements yet.</td></tr>
        <?php else: ?>
          <?php foreach ($movements as $m): ?>
            <tr>
              <td class="text-xs text-slate-500 whitespace-nowrap"><?= e(bs_date($m['created_at'])) ?></td>
              <td>
                <div class="font-medium text-slate-800"><?= e($m['product_name']) ?></div>
                <div class="text-[11px] font-mono text-slate-400"><?= e($m['sku']) ?></div>
              </td>
              <td>
                <?php
                  $bCls = $m['type'] === 'stock_in' ? 'badge-green' : ($m['type'] === 'stock_out' ? 'badge-red' : 'badge-amber');
                ?>
                <span class="badge <?= $bCls ?>"><?= e(str_replace('_', ' ', $m['type'])) ?></span>
              </td>
              <td class="text-right text-slate-500"><?= qty($m['previous_quantity']) ?></td>
              <td class="text-right font-semibold"><?= qty($m['quantity']) ?></td>
              <td class="text-right font-bold text-slate-900"><?= qty($m['new_quantity']) ?></td>
              <td class="text-xs text-slate-600"><?= e($m['reason'] ?? '—') ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div id="stockAdjustModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Record Stock Movement</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/stock/adjust') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div>
        <label class="label">Product *</label>
        <select name="product_id" required class="input">
          <?php foreach ($products as $p): ?>
            <option value="<?= (int) $p['id'] ?>"><?= e($p['name']) ?> (Cur: <?= qty($p['stock_quantity']) ?> <?= e($p['unit']) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label">Movement Type *</label>
          <select name="type" class="input">
            <option value="stock_in">Stock In (+)</option>
            <option value="stock_out">Stock Out (-)</option>
            <option value="adjustment">Set Exact Qty (=)</option>
          </select>
        </div>
        <div>
          <label class="label">Quantity *</label>
          <input type="number" step="0.01" min="0" name="quantity" required class="input">
        </div>
      </div>
      <div>
        <label class="label">Reason / Reference</label>
        <input type="text" name="reason" class="input" placeholder="e.g. Damaged item, physical count, restock">
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Apply Movement</button>
      </div>
    </form>
  </div>
</div>
