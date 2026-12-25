<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Other Income</h1>
    <p class="text-sm text-slate-500">Track non-sales income (delivery fees, commissions, scrap, interest) with TDS &amp; VAT.</p>
  </div>
  <div class="flex items-center gap-3">
    <div class="text-right">
      <div class="text-[10px] font-semibold uppercase text-slate-500">Total Other Income</div>
      <div class="text-lg font-bold text-green-700"><?= e(money($totalIncome, $cur)) ?></div>
    </div>
    <button type="button" data-modal-open="addIncomeModal" class="btn btn-primary btn-sm">
      <i data-lucide="plus" class="w-4 h-4"></i> Add Income
    </button>
  </div>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr><th>Date (BS)</th><th>Title</th><th>Category</th><th>Method</th><th class="text-right">TDS</th><th class="text-right">VAT</th><th class="text-right">Amount</th></tr>
      </thead>
      <tbody>
        <?php if (empty($incomes)): ?>
          <tr><td colspan="7" class="text-center text-slate-400 py-10">No other income recorded yet.</td></tr>
        <?php else: foreach ($incomes as $inc): ?>
          <tr>
            <td class="text-xs text-slate-500 whitespace-nowrap"><?= e(bs_date($inc['income_date'])) ?></td>
            <td>
              <div class="font-semibold text-slate-900"><?= e($inc['title']) ?></div>
              <?php if (!empty($inc['notes'])): ?><div class="text-xs text-slate-500"><?= e($inc['notes']) ?></div><?php endif; ?>
            </td>
            <td><span class="badge badge-blue"><?= e($inc['category']) ?></span></td>
            <td class="text-xs text-slate-600"><?= e($inc['payment_method']) ?></td>
            <td class="text-right text-xs text-slate-500"><?= e(money($inc['tds_amount'], $cur)) ?></td>
            <td class="text-right text-xs text-slate-500"><?= e(money($inc['vat_amount'], $cur)) ?></td>
            <td class="text-right font-bold text-green-700"><?= e(money($inc['amount'], $cur)) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div id="addIncomeModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Record Other Income</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/incomes') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div><label class="label">Income Title *</label><input type="text" name="title" required class="input" placeholder="e.g. Commission Received"></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Category</label><input type="text" name="category" value="Service Income" class="input"></div>
        <div><label class="label">Date</label><input type="date" name="income_date" value="<?= date('Y-m-d') ?>" class="input"></div>
      </div>
      <div class="grid grid-cols-3 gap-3">
        <div><label class="label">Amount *</label><input type="number" step="0.01" min="0.01" name="amount" required class="input"></div>
        <div><label class="label">TDS</label><input type="number" step="0.01" min="0" name="tds_amount" value="0" class="input"></div>
        <div><label class="label">VAT</label><input type="number" step="0.01" min="0" name="vat_amount" value="0" class="input"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label">Payment Method</label>
          <select name="payment_method" class="input">
            <option value="bank_transfer">Bank Transfer</option>
            <option value="cash">Cash</option>
            <option value="eSewa">eSewa</option>
            <option value="Khalti">Khalti</option>
          </select>
        </div>
        <div><label class="label">Notes</label><input type="text" name="notes" class="input"></div>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Income</button>
      </div>
    </form>
  </div>
</div>
