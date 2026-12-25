<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Suppliers</h1>
    <p class="text-sm text-slate-500">Manage wholesale suppliers and settle outstanding payables.</p>
  </div>
  <button type="button" data-modal-open="addSupplierModal" class="btn btn-primary btn-sm">
    <i data-lucide="plus" class="w-4 h-4"></i> Add Supplier
  </button>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Supplier</th>
          <th>Phone</th>
          <th>PAN / VAT</th>
          <th class="text-right">Total Purchases</th>
          <th class="text-right">Paid</th>
          <th class="text-right">Payable</th>
          <th class="text-right">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($suppliers)): ?>
          <tr><td colspan="7" class="text-center text-slate-400 py-10">No suppliers yet.</td></tr>
        <?php else: ?>
          <?php foreach ($suppliers as $s): ?>
            <tr>
              <td>
                <div class="font-semibold text-slate-900"><?= e($s['name']) ?></div>
                <div class="text-xs text-slate-500"><?= e($s['address'] ?? '') ?></div>
              </td>
              <td class="text-sm text-slate-600"><?= e($s['phone'] ?? '—') ?></td>
              <td class="font-mono text-xs text-slate-500"><?= e($s['pan_vat_number'] ?? '—') ?></td>
              <td class="text-right"><?= e(money($s['total_purchases'], $cur)) ?></td>
              <td class="text-right text-green-700"><?= e(money($s['total_paid'], $cur)) ?></td>
              <td class="text-right font-bold <?= (float) $s['outstanding_payable'] > 0 ? 'text-red-600' : 'text-slate-400' ?>">
                <?= e(money($s['outstanding_payable'], $cur)) ?>
              </td>
              <td class="text-right">
                <?php if ((float) $s['outstanding_payable'] > 0): ?>
                  <button type="button"
                          class="btn btn-secondary btn-sm"
                          onclick="document.getElementById('spay_supplier_id').value='<?= (int) $s['id'] ?>';document.getElementById('spay_name').textContent=<?= json_encode($s['name']) ?>;document.getElementById('spay_amount').value='<?= (float) $s['outstanding_payable'] ?>';openModal('supplierPayModal')">
                    Pay Due
                  </button>
                <?php else: ?>
                  <span class="badge badge-green">Settled</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Supplier Modal -->
<div id="addSupplierModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Add Supplier</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/suppliers') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div>
        <label class="label">Supplier Name *</label>
        <input type="text" name="name" required class="input" placeholder="e.g. Kalimati Wholesale Traders">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Phone</label><input type="text" name="phone" class="input"></div>
        <div><label class="label">PAN / VAT No.</label><input type="text" name="pan_vat_number" class="input"></div>
      </div>
      <div><label class="label">Email</label><input type="email" name="email" class="input"></div>
      <div><label class="label">Address</label><input type="text" name="address" class="input"></div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Supplier</button>
      </div>
    </form>
  </div>
</div>

<!-- Pay Supplier Modal -->
<div id="supplierPayModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Pay <span id="spay_name">Supplier</span></h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/suppliers/payment') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" id="spay_supplier_id" name="supplier_id">
      <div><label class="label">Amount (NPR) *</label><input id="spay_amount" type="number" step="0.01" min="0.01" name="amount" required class="input"></div>
      <div>
        <label class="label">Payment Method</label>
        <select name="payment_method" class="input">
          <option value="bank_transfer">Bank Transfer</option>
          <option value="cash">Cash</option>
          <option value="eSewa">eSewa</option>
          <option value="Khalti">Khalti</option>
        </select>
      </div>
      <div><label class="label">Reference / Note</label><input type="text" name="notes" class="input" placeholder="Cheque / Transfer ref"></div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Record Payment</button>
      </div>
    </form>
  </div>
</div>
