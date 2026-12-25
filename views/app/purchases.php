<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Purchases</h1>
    <p class="text-sm text-slate-500">Record supplier bills and automatically restock inventory.</p>
  </div>
  <button type="button" data-modal-open="newPurchaseModal" class="btn btn-primary btn-sm">
    <i data-lucide="plus" class="w-4 h-4"></i> New Purchase
  </button>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Purchase #</th>
          <th>Supplier Inv</th>
          <th>Supplier</th>
          <th>Date (BS)</th>
          <th class="text-right">Total</th>
          <th class="text-right">Due</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($purchases)): ?>
          <tr><td colspan="7" class="text-center text-slate-400 py-10">No purchases recorded yet.</td></tr>
        <?php else: ?>
          <?php foreach ($purchases as $p): ?>
            <tr>
              <td class="font-mono text-xs font-semibold text-blue-600"><?= e($p['purchase_number']) ?></td>
              <td class="font-mono text-xs text-slate-500"><?= e($p['supplier_invoice_number'] ?? '—') ?></td>
              <td class="font-medium"><?= e($p['supplier_name']) ?></td>
              <td class="text-xs text-slate-500"><?= e(bs_date($p['purchase_date'])) ?></td>
              <td class="text-right font-semibold"><?= e(money($p['total'], $cur)) ?></td>
              <td class="text-right <?= (float) $p['due_amount'] > 0 ? 'text-red-600 font-semibold' : 'text-slate-400' ?>"><?= e(money($p['due_amount'], $cur)) ?></td>
              <td><span class="badge badge-green"><?= e($p['status']) ?></span></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- New Purchase Modal -->
<div id="newPurchaseModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Record Purchase (Auto Stock-In)</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/purchases') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label">Supplier *</label>
          <select name="supplier_id" required class="input">
            <?php foreach ($suppliers as $s): ?>
              <option value="<?= (int) $s['id'] ?>"><?= e($s['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div>
          <label class="label">Supplier Invoice #</label>
          <input type="text" name="supplier_invoice_number" class="input" placeholder="e.g. KWT-2026">
        </div>
      </div>
      <div>
        <label class="label">Product *</label>
        <select name="product_id" required class="input">
          <?php foreach ($products as $pr): ?>
            <option value="<?= (int) $pr['id'] ?>"><?= e($pr['name']) ?> (Cost: <?= number_format((float) $pr['purchase_price'], 2) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="grid grid-cols-3 gap-3">
        <div><label class="label">Qty *</label><input type="number" step="0.01" min="0.01" name="quantity" required value="1" class="input"></div>
        <div><label class="label">Unit Cost *</label><input type="number" step="0.01" min="0" name="purchase_price" required class="input"></div>
        <div><label class="label">Paid Amount</label><input type="number" step="0.01" min="0" name="paid_amount" value="0" class="input"></div>
      </div>
      <div class="grid grid-cols-2 gap-3 items-center">
        <div>
          <label class="label">Date</label>
          <input type="date" name="purchase_date" value="<?= date('Y-m-d') ?>" class="input">
        </div>
        <label class="flex items-center gap-2 text-sm text-slate-700 pt-5">
          <input type="checkbox" name="vat_enabled" value="1" class="rounded border-slate-300">
          Add 13% VAT
        </label>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Purchase &amp; Stock In</button>
      </div>
    </form>
  </div>
</div>
