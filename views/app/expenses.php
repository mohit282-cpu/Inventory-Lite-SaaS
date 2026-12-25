<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Expenses</h1>
    <p class="text-sm text-slate-500">Track rent, electricity, transport, salaries, and daily operating costs.</p>
  </div>
  <div class="flex items-center gap-3">
    <div class="text-right">
      <div class="text-[10px] font-semibold uppercase text-slate-500">Total Shown</div>
      <div class="text-lg font-bold text-slate-900"><?= e(money($totalExpenses, $cur)) ?></div>
    </div>
    <button type="button" data-modal-open="addExpenseModal" class="btn btn-primary btn-sm">
      <i data-lucide="plus" class="w-4 h-4"></i> Add Expense
    </button>
  </div>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Date (BS)</th>
          <th>Title</th>
          <th>Category</th>
          <th>Method</th>
          <th>Description</th>
          <th class="text-right">Amount</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($expenses)): ?>
          <tr><td colspan="6" class="text-center text-slate-400 py-10">No expenses recorded yet.</td></tr>
        <?php else: ?>
          <?php foreach ($expenses as $ex): ?>
            <tr>
              <td class="text-xs text-slate-500 whitespace-nowrap"><?= e(bs_date($ex['expense_date'])) ?></td>
              <td class="font-semibold text-slate-900"><?= e($ex['title']) ?></td>
              <td><span class="badge badge-slate"><?= e($ex['category']) ?></span></td>
              <td class="text-xs text-slate-600"><?= e($ex['payment_method']) ?></td>
              <td class="text-xs text-slate-500"><?= e($ex['description'] ?? '—') ?></td>
              <td class="text-right font-bold text-red-600"><?= e(money($ex['amount'], $cur)) ?></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div id="addExpenseModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Record Expense</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/expenses') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div><label class="label">Title *</label><input type="text" name="title" required class="input" placeholder="e.g. Shop Rent"></div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label">Category *</label>
          <select name="category" class="input">
            <option>Rent</option>
            <option>Utilities</option>
            <option>Salaries</option>
            <option>Transport</option>
            <option>Maintenance</option>
            <option>Marketing</option>
            <option>Other</option>
          </select>
        </div>
        <div><label class="label">Amount (NPR) *</label><input type="number" step="0.01" min="0.01" name="amount" required class="input"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Date</label><input type="date" name="expense_date" value="<?= date('Y-m-d') ?>" class="input"></div>
        <div>
          <label class="label">Method</label>
          <select name="payment_method" class="input">
            <option value="cash">Cash</option>
            <option value="eSewa">eSewa</option>
            <option value="Khalti">Khalti</option>
            <option value="bank_transfer">Bank Transfer</option>
          </select>
        </div>
      </div>
      <div><label class="label">Description</label><input type="text" name="description" class="input" placeholder="Optional details"></div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Expense</button>
      </div>
    </form>
  </div>
</div>
