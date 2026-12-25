<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Quotations &amp; Estimates</h1>
    <p class="text-sm text-slate-500">Create customer quotes and convert them to real Sales &amp; Tax Invoices in one click.</p>
  </div>
  <button type="button" data-modal-open="addQuoteModal" class="btn btn-primary btn-sm">
    <i data-lucide="plus" class="w-4 h-4"></i> New Quotation
  </button>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Quote #</th>
          <th>Customer</th>
          <th>Date (BS)</th>
          <th>Valid Until</th>
          <th class="text-right">Total</th>
          <th>Status</th>
          <th class="text-right">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($quotations)): ?>
          <tr><td colspan="7" class="text-center text-slate-400 py-10">No quotations yet.</td></tr>
        <?php else: foreach ($quotations as $q): ?>
          <tr>
            <td class="font-mono text-xs font-semibold text-blue-600"><?= e($q['quotation_number']) ?></td>
            <td><?= e($q['customer_name'] ?? 'Walk-in') ?></td>
            <td class="text-xs text-slate-500"><?= e(bs_date($q['quote_date'])) ?></td>
            <td class="text-xs text-slate-500"><?= $q['valid_until'] ? e(bs_date($q['valid_until'])) : '—' ?></td>
            <td class="text-right font-semibold"><?= e(money($q['total'], $cur)) ?></td>
            <td>
              <span class="badge <?= $q['status'] === 'CONVERTED' ? 'badge-green' : ($q['status'] === 'REJECTED' ? 'badge-red' : 'badge-blue') ?>">
                <?= e($q['status']) ?>
              </span>
            </td>
            <td class="text-right">
              <?php if ($q['status'] !== 'CONVERTED'): ?>
                <form method="POST" action="<?= url('/app/quotations/' . $q['id'] . '/convert') ?>" class="inline" data-confirm="Convert this quotation into a completed Sale & Tax Invoice?">
                  <?= \App\Core\Csrf::field() ?>
                  <button type="submit" class="btn btn-primary btn-sm">Convert to Sale</button>
                </form>
              <?php elseif (!empty($q['converted_sale_id'])): ?>
                <a href="<?= url('/app/sales/' . $q['converted_sale_id']) ?>" class="btn btn-secondary btn-sm">View Sale</a>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div id="addQuoteModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Create Quotation / Estimate</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/quotations') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label">Customer</label>
          <select name="customer_id" class="input">
            <option value="">Walk-in Customer</option>
            <?php foreach ($customers as $c): ?>
              <option value="<?= (int) $c['id'] ?>"><?= e($c['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div><label class="label">Valid Until</label><input type="date" name="valid_until" value="<?= date('Y-m-d', strtotime('+15 days')) ?>" class="input"></div>
      </div>
      <div>
        <label class="label">Product *</label>
        <select name="product_id" required class="input">
          <?php foreach ($products as $pr): ?>
            <option value="<?= (int) $pr['id'] ?>"><?= e($pr['name']) ?> (<?= e(money($pr['selling_price'], $cur)) ?>)</option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="grid grid-cols-3 gap-3 items-center">
        <div><label class="label">Quantity *</label><input type="number" step="0.01" min="0.01" name="quantity" required value="1" class="input"></div>
        <div><label class="label">Discount (Rs)</label><input type="number" step="0.01" min="0" name="discount" value="0" class="input"></div>
        <label class="flex items-center gap-2 text-sm pt-5"><input type="checkbox" name="vat_enabled" value="1" checked class="rounded border-slate-300"> 13% VAT</label>
      </div>
      <div><label class="label">Notes</label><input type="text" name="notes" class="input" placeholder="Delivery terms, validity note..."></div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Quotation</button>
      </div>
    </form>
  </div>
</div>
