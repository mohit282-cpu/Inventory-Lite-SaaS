<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Income &amp; Expense</h1>
    <p class="text-sm text-slate-600">Unified view of non-sales income and daily operating expenses.</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="<?= url('/app/incomes') ?>" class="btn btn-secondary btn-sm">+ Manage Income</a>
    <a href="<?= url('/app/expenses') ?>" class="btn btn-primary btn-sm">+ Manage Expenses</a>
  </div>
</div>

<div class="grid sm:grid-cols-3 gap-4 mb-6">
  <div class="card p-5"><div class="text-xs font-semibold uppercase text-slate-600">Total Other Income</div><div class="mt-2 text-2xl font-bold text-green-700"><?= e(money($totalIncome, $cur)) ?></div></div>
  <div class="card p-5"><div class="text-xs font-semibold uppercase text-slate-600">Total Expenses</div><div class="mt-2 text-2xl font-bold text-red-700"><?= e(money($totalExpenses, $cur)) ?></div></div>
  <div class="card p-5"><div class="text-xs font-semibold uppercase text-slate-600">Net Cashflow</div><div class="mt-2 text-2xl font-bold <?= ($totalIncome - $totalExpenses) >= 0 ? 'text-green-700' : 'text-red-700' ?>"><?= e(money($totalIncome - $totalExpenses, $cur)) ?></div></div>
</div>

<div class="grid lg:grid-cols-2 gap-6">
  <div class="card overflow-hidden">
    <div class="px-5 py-3.5 border-b font-semibold text-slate-900">Recent Other Income</div>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Date (BS)</th><th>Title</th><th class="text-right">Amount</th></tr></thead>
      <tbody>
        <?php if (empty($incomes)): ?><tr><td colspan="3" class="text-center text-slate-500 py-6">No records yet.</td></tr><?php else: foreach ($incomes as $i): ?>
          <tr><td class="text-xs text-slate-600"><?= e(bs_date($i['income_date'])) ?></td><td class="font-medium"><?= e($i['title']) ?></td><td class="text-right font-bold text-green-700"><?= e(money($i['amount'], $cur)) ?></td></tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table></div>
  </div>
  <div class="card overflow-hidden">
    <div class="px-5 py-3.5 border-b font-semibold text-slate-900">Recent Expenses</div>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Date (BS)</th><th>Title</th><th class="text-right">Amount</th></tr></thead>
      <tbody>
        <?php if (empty($expenses)): ?><tr><td colspan="3" class="text-center text-slate-500 py-6">No records yet.</td></tr><?php else: foreach ($expenses as $ex): ?>
          <tr><td class="text-xs text-slate-600"><?= e(bs_date($ex['expense_date'])) ?></td><td class="font-medium"><?= e($ex['title']) ?></td><td class="text-right font-bold text-red-700"><?= e(money($ex['amount'], $cur)) ?></td></tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table></div>
  </div>
</div>
