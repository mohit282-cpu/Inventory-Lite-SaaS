<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Customers</h1>
    <p class="text-sm text-slate-500">Customer directory, PAN numbers, and Udhaar balances.</p>
  </div>
  <button type="button" data-modal-open="addCustomerModal" class="btn btn-primary btn-sm">
    <i data-lucide="user-plus" class="w-4 h-4"></i> Add Customer
  </button>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Phone</th>
          <th>Address</th>
          <th>PAN</th>
          <th class="text-right">Udhaar Due</th>
          <th class="text-right">Ledger</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($customers)): ?>
          <tr><td colspan="6" class="text-center text-slate-400 py-10">No customers yet.</td></tr>
        <?php else: ?>
          <?php foreach ($customers as $c): ?>
            <tr>
              <td class="font-semibold text-slate-900"><?= e($c['name']) ?></td>
              <td class="text-slate-600"><?= e($c['phone'] ?? '—') ?></td>
              <td class="text-slate-500 text-xs"><?= e($c['address'] ?? '—') ?></td>
              <td class="font-mono text-xs text-slate-500"><?= e($c['pan_number'] ?? '—') ?></td>
              <td class="text-right font-bold <?= (float) $c['total_due'] > 0 ? 'text-amber-700' : 'text-green-700' ?>">
                <?= e(money($c['total_due'], $cur)) ?>
              </td>
              <td class="text-right">
                <a href="<?= url('/app/customers/' . $c['id']) ?>" class="btn btn-secondary btn-sm">View Ledger</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Customer Modal -->
<div id="addCustomerModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Add Customer</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/customers') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div>
        <label class="label">Customer Name *</label>
        <input type="text" name="name" required class="input" placeholder="e.g. Sita Devi Karki">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label">Phone</label>
          <input type="text" name="phone" class="input" placeholder="98XXXXXXXX">
        </div>
        <div>
          <label class="label">PAN Number</label>
          <input type="text" name="pan_number" class="input" placeholder="Optional">
        </div>
      </div>
      <div>
        <label class="label">Email</label>
        <input type="email" name="email" class="input" placeholder="Optional">
      </div>
      <div>
        <label class="label">Address</label>
        <input type="text" name="address" class="input" placeholder="City / Tole">
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Customer</button>
      </div>
    </form>
  </div>
</div>
