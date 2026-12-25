<?php
$cur = \App\Core\Auth::business()['currency'] ?? 'NPR';
$rtab = $_GET['tab'] ?? 'pnl';
$totalCashBank = array_sum(array_map(fn($a) => (float) $a['current_balance'], $accounts));
$totalAssets = $totalCashBank + $summary['due_sales'] + $inventoryValue + $fixedAssets;
$totalLiabilities = $supplierPayable + max(0, $summary['net_vat_payable']);
$equity = $totalAssets - $totalLiabilities;
?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Financial Reports &amp; Alerts</h1>
    <p class="text-sm text-slate-500">Profit &amp; Loss, Balance Sheet, Trial Balance, Nepal VAT Schedules (7–10), and Product Expiry Alerts.</p>
  </div>
  <button type="button" onclick="window.print()" class="btn btn-secondary btn-sm no-print">
    <i data-lucide="printer" class="w-4 h-4"></i> Print Report
  </button>
</div>

<div class="no-print inline-flex flex-wrap gap-1.5 bg-white border border-slate-200 rounded-xl p-1.5 mb-6">
  <?php foreach (['pnl' => 'Profit & Loss', 'balance_sheet' => 'Balance Sheet', 'trial_balance' => 'Trial Balance', 'vat_schedules' => 'VAT Schedules (7-10)', 'expiry' => 'Expiry Alerts (' . count($expiring) . ')'] as $k => $lbl): ?>
    <a href="<?= url('/app/reports?tab=' . $k) ?>" class="px-3.5 py-1.5 rounded-lg text-xs font-semibold <?= $rtab === $k ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>"><?= e($lbl) ?></a>
  <?php endforeach; ?>
</div>

<?php if ($rtab === 'balance_sheet'): ?>
  <div class="grid md:grid-cols-2 gap-6">
    <div class="card p-6 space-y-3 text-sm">
      <h2 class="font-bold text-lg text-slate-900 border-b pb-2">Assets</h2>
      <div class="flex justify-between"><span>Cash, Bank &amp; Wallets</span><strong><?= e(money($totalCashBank, $cur)) ?></strong></div>
      <div class="flex justify-between"><span>Accounts Receivable (Udhaar)</span><strong><?= e(money($summary['due_sales'], $cur)) ?></strong></div>
      <div class="flex justify-between"><span>Inventory Stock (at Cost)</span><strong><?= e(money($inventoryValue, $cur)) ?></strong></div>
      <div class="flex justify-between"><span>Fixed Store Assets</span><strong><?= e(money($fixedAssets, $cur)) ?></strong></div>
      <div class="flex justify-between pt-3 border-t text-base font-extrabold text-blue-700"><span>Total Assets</span><span><?= e(money($totalAssets, $cur)) ?></span></div>
    </div>
    <div class="card p-6 space-y-3 text-sm">
      <h2 class="font-bold text-lg text-slate-900 border-b pb-2">Liabilities &amp; Equity</h2>
      <div class="flex justify-between"><span>Accounts Payable (Suppliers)</span><strong><?= e(money($supplierPayable, $cur)) ?></strong></div>
      <div class="flex justify-between"><span>VAT Payable</span><strong><?= e(money(max(0, $summary['net_vat_payable']), $cur)) ?></strong></div>
      <div class="flex justify-between pt-2 border-t font-semibold"><span>Total Liabilities</span><span><?= e(money($totalLiabilities, $cur)) ?></span></div>
      <div class="flex justify-between pt-2"><span>Owner&rsquo;s Equity (Calculated)</span><strong class="text-green-700"><?= e(money($equity, $cur)) ?></strong></div>
      <div class="flex justify-between pt-3 border-t text-base font-extrabold text-blue-700"><span>Total Liabilities &amp; Equity</span><span><?= e(money($totalLiabilities + $equity, $cur)) ?></span></div>
    </div>
  </div>

<?php elseif ($rtab === 'trial_balance'): ?>
  <div class="card overflow-hidden">
    <div class="px-5 py-3.5 border-b font-semibold">Trial Balance Summary (Live)</div>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Account Head</th><th>Type</th><th class="text-right">Debit (Dr)</th><th class="text-right">Credit (Cr)</th></tr></thead>
      <tbody>
        <tr><td>Cash, Bank &amp; Wallets</td><td><span class="badge badge-blue">Asset</span></td><td class="text-right font-semibold"><?= e(money($totalCashBank, $cur)) ?></td><td class="text-right">—</td></tr>
        <tr><td>Accounts Receivable (Udhaar)</td><td><span class="badge badge-blue">Asset</span></td><td class="text-right font-semibold"><?= e(money($summary['due_sales'], $cur)) ?></td><td class="text-right">—</td></tr>
        <tr><td>Inventory Stock</td><td><span class="badge badge-blue">Asset</span></td><td class="text-right font-semibold"><?= e(money($inventoryValue, $cur)) ?></td><td class="text-right">—</td></tr>
        <tr><td>Fixed Store Assets</td><td><span class="badge badge-blue">Asset</span></td><td class="text-right font-semibold"><?= e(money($fixedAssets, $cur)) ?></td><td class="text-right">—</td></tr>
        <tr><td>Cost of Goods Sold (COGS)</td><td><span class="badge badge-amber">Expense</span></td><td class="text-right font-semibold"><?= e(money($summary['cogs'], $cur)) ?></td><td class="text-right">—</td></tr>
        <tr><td>Operating Expenses</td><td><span class="badge badge-amber">Expense</span></td><td class="text-right font-semibold"><?= e(money($summary['expenses'], $cur)) ?></td><td class="text-right">—</td></tr>
        <tr><td>Sales Revenue (Taxable)</td><td><span class="badge badge-green">Income</span></td><td class="text-right">—</td><td class="text-right font-semibold"><?= e(money($summary['taxable_sales'], $cur)) ?></td></tr>
        <tr><td>Other Income</td><td><span class="badge badge-green">Income</span></td><td class="text-right">—</td><td class="text-right font-semibold"><?= e(money($otherIncome, $cur)) ?></td></tr>
        <tr><td>Accounts Payable (Suppliers)</td><td><span class="badge badge-red">Liability</span></td><td class="text-right">—</td><td class="text-right font-semibold"><?= e(money($supplierPayable, $cur)) ?></td></tr>
        <tr><td>Net VAT Payable</td><td><span class="badge badge-red">Liability</span></td><td class="text-right">—</td><td class="text-right font-semibold"><?= e(money(max(0, $summary['net_vat_payable']), $cur)) ?></td></tr>
      </tbody>
    </table></div>
  </div>

<?php elseif ($rtab === 'vat_schedules'): ?>
  <div class="grid sm:grid-cols-2 gap-4">
    <div class="card p-5"><div class="badge badge-blue mb-2">Schedule 7</div><h3 class="font-bold text-slate-900">VAT Account Summary</h3><p class="text-xs text-slate-500 mt-1 mb-3">Output VAT collected vs Input VAT claimable.</p><div class="text-sm space-y-1"><div>Output VAT: <strong><?= e(money($summary['output_vat'], $cur)) ?></strong></div><div>Input VAT: <strong><?= e(money($summary['input_vat'], $cur)) ?></strong></div><div>Net: <strong><?= e(money($summary['net_vat_payable'], $cur)) ?></strong></div></div></div>
    <div class="card p-5"><div class="badge badge-blue mb-2">Schedule 8</div><h3 class="font-bold text-slate-900">Purchase Register</h3><p class="text-xs text-slate-500 mt-1 mb-3">Filing-ready purchase book export.</p><a href="<?= url('/app/audit/export/purchases') ?>" class="btn btn-secondary btn-sm">Download CSV</a></div>
    <div class="card p-5"><div class="badge badge-blue mb-2">Schedule 9</div><h3 class="font-bold text-slate-900">Sales Register</h3><p class="text-xs text-slate-500 mt-1 mb-3">Filing-ready sales book export.</p><a href="<?= url('/app/audit/export/sales') ?>" class="btn btn-secondary btn-sm">Download CSV</a></div>
    <div class="card p-5"><div class="badge badge-blue mb-2">Schedule 10</div><h3 class="font-bold text-slate-900">VAT Return Summary</h3><p class="text-xs text-slate-500 mt-1 mb-3">Taxable Sales: <?= e(money($summary['taxable_sales'], $cur)) ?> · Taxable Purchases: <?= e(money($summary['taxable_purchases'], $cur)) ?></p><a href="<?= url('/app/audit?tab=vat_summary') ?>" class="btn btn-secondary btn-sm">Open Full VAT Summary</a></div>
  </div>

<?php elseif ($rtab === 'expiry'): ?>
  <div class="card overflow-hidden">
    <div class="px-5 py-3.5 border-b font-semibold text-slate-900">Expired &amp; Near-Expiry Products (within 30 days)</div>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Product</th><th>SKU</th><th class="text-right">Stock</th><th>Expiry Date (AD / BS)</th><th>Status</th></tr></thead>
      <tbody>
        <?php if (empty($expiring)): ?>
          <tr><td colspan="5" class="text-center text-green-700 py-8 font-medium">No expired or expiring products found!</td></tr>
        <?php else: foreach ($expiring as $ep): ?>
          <?php $isExpired = strtotime($ep['expiry_date']) < strtotime(date('Y-m-d')); ?>
          <tr>
            <td class="font-semibold"><?= e($ep['name']) ?></td>
            <td class="font-mono text-xs"><?= e($ep['sku']) ?></td>
            <td class="text-right"><?= qty($ep['stock_quantity']) ?> <?= e($ep['unit']) ?></td>
            <td class="text-xs"><?= e($ep['expiry_date']) ?> (<?= e(bs_date($ep['expiry_date'])) ?> BS)</td>
            <td><span class="badge <?= $isExpired ? 'badge-red' : 'badge-amber' ?>"><?= $isExpired ? 'EXPIRED' : 'EXPIRING SOON' ?></span></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table></div>
  </div>

<?php else: /* pnl */ ?>
  <div class="card p-6 max-w-2xl space-y-3 text-sm">
    <h2 class="font-bold text-lg text-slate-900 border-b pb-2">Profit &amp; Loss Statement</h2>
    <div class="flex justify-between py-1"><span>Sales Revenue (Taxable)</span><strong><?= e(money($summary['taxable_sales'], $cur)) ?></strong></div>
    <div class="flex justify-between py-1"><span>Add: Other Non-Sales Income</span><strong class="text-green-700">+<?= e(money($otherIncome, $cur)) ?></strong></div>
    <div class="flex justify-between py-1"><span>Less: Cost of Goods Sold (COGS)</span><strong class="text-red-600">-<?= e(money($summary['cogs'], $cur)) ?></strong></div>
    <div class="flex justify-between py-2 bg-slate-50 px-2 rounded font-semibold"><span>Gross Profit</span><span class="text-blue-700"><?= e(money($summary['gross_profit'] + $otherIncome, $cur)) ?></span></div>
    <div class="flex justify-between py-1"><span>Less: Sales Returns</span><strong class="text-red-600">-<?= e(money($summary['return_total'], $cur)) ?></strong></div>
    <div class="flex justify-between py-1"><span>Less: Operating Expenses</span><strong class="text-red-600">-<?= e(money($summary['expenses'], $cur)) ?></strong></div>
    <div class="flex justify-between py-3 border-t text-lg font-extrabold">
      <span>Net Profit / (Loss)</span>
      <span class="<?= ($summary['net_profit'] + $otherIncome) >= 0 ? 'text-green-700' : 'text-red-600' ?>"><?= e(money($summary['net_profit'] + $otherIncome, $cur)) ?></span>
    </div>
  </div>
<?php endif; ?>
