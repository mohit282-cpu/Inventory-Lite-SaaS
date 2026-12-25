<?php
$biz = \App\Core\Auth::business();
$cur = $biz['currency'] ?? 'NPR';
$activeTab = $tab ?? 'overview';
$tabs = [
    'overview' => 'Overview',
    'sales_register' => 'Sales Register',
    'purchase_register' => 'Purchase Register',
    'vat_summary' => 'VAT / Tax Summary',
    'customer_ledger' => 'Customer Ledger',
    'supplier_ledger' => 'Supplier Ledger',
    'payment_audit' => 'Payment Audit',
    'inventory_cogs' => 'Inventory & COGS',
    'profitability' => 'Profitability',
    'returns' => 'Returns & Adjustments',
    'cancelled' => 'Cancelled Docs',
    'audit_trail' => 'Audit Trail',
    'sequence_audit' => 'Sequence Audit',
    'ird_readiness' => 'IRD Readiness',
    'reconciliation' => 'Reconciliation',
    'export_center' => 'Export Center',
];
?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Audit &amp; Compliance Center</h1>
    <p class="text-sm text-slate-500">Financial visibility, tax reporting, ledgers, and transaction-level audit evidence.</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="<?= url('/app/audit/export/sales') ?>" class="btn btn-primary btn-sm">
      <i data-lucide="download" class="w-4 h-4"></i> Export Sales CSV
    </a>
  </div>
</div>

<!-- Filter Bar -->
<form method="GET" action="<?= url('/app/audit') ?>" class="card p-4 mb-5">
  <input type="hidden" name="tab" value="<?= e($activeTab) ?>">
  <div class="flex items-center justify-between mb-3">
    <span class="text-xs font-semibold uppercase tracking-wider text-slate-500">Audit &amp; Compliance Filters</span>
    <a href="<?= url('/app/audit?tab=' . urlencode($activeTab)) ?>" class="text-xs text-zinc-900 font-medium underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900">Reset Filters</a>
  </div>
  <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
    <div>
      <label class="label text-[11px]">Fiscal Year</label>
      <input type="text" name="fiscal_year" value="<?= e($filters['fiscal_year'] ?? '') ?>" placeholder="2083/84" class="input text-xs py-1.5">
    </div>
    <div>
      <label class="label text-[11px]">From Date</label>
      <input type="date" name="date_from" value="<?= e($filters['date_from'] ?? '') ?>" class="input text-xs py-1.5">
    </div>
    <div>
      <label class="label text-[11px]">To Date</label>
      <input type="date" name="date_to" value="<?= e($filters['date_to'] ?? '') ?>" class="input text-xs py-1.5">
    </div>
    <div>
      <label class="label text-[11px]">Customer</label>
      <select name="customer_id" class="input text-xs py-1.5">
        <option value="">All Customers</option>
        <?php foreach ($customers as $c): ?>
          <option value="<?= (int) $c['id'] ?>" <?= (string) ($filters['customer_id'] ?? '') === (string) $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div>
      <label class="label text-[11px]">Payment Method</label>
      <select name="payment_method" class="input text-xs py-1.5">
        <option value="">All Methods</option>
        <?php foreach (['cash','eSewa','Khalti','bank_transfer','card','credit','full_udhaar'] as $pm): ?>
          <option value="<?= $pm ?>" <?= ($filters['payment_method'] ?? '') === $pm ? 'selected' : '' ?>><?= e($pm) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="flex items-end">
      <button type="submit" class="btn btn-secondary btn-sm w-full py-1.5">Apply Filters</button>
    </div>
  </div>
</form>

<!-- 16 Scrollable Tabs -->
<div class="mb-5 overflow-x-auto pb-1">
  <div class="inline-flex gap-1.5 bg-white border border-slate-200 rounded-lg p-1.5 min-w-max">
    <?php foreach ($tabs as $key => $label): ?>
      <?php $qs = http_build_query(array_filter(array_merge($filters, ['tab' => $key]))); ?>
      <a href="<?= url('/app/audit?' . $qs) ?>"
         class="px-3 py-1.5 rounded-lg text-xs font-semibold whitespace-nowrap transition-colors <?= $activeTab === $key ? 'bg-zinc-900 text-white' : 'text-slate-600 hover:bg-slate-100' ?>">
        <?= e($label) ?>
      </a>
    <?php endforeach; ?>
  </div>
</div>

<!-- Tab Content -->
<?php if ($activeTab === 'overview'): ?>
  <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
    <div class="card p-5"><div class="text-xs font-semibold text-slate-500 uppercase">Taxable Sales</div><div class="mt-2 text-2xl font-bold"><?= e(money($summary['taxable_sales'], $cur)) ?></div><div class="text-xs text-slate-500 mt-1"><?= (int) $summary['total_bills'] ?> bills (<?= (int) $summary['cancelled_bills'] ?> cancelled)</div></div>
    <div class="card p-5"><div class="text-xs font-semibold text-slate-500 uppercase">Output VAT (Sales)</div><div class="mt-2 text-2xl font-bold text-blue-700"><?= e(money($summary['output_vat'], $cur)) ?></div><div class="text-xs text-slate-500 mt-1">Input VAT: <?= e(money($summary['input_vat'], $cur)) ?></div></div>
    <div class="card p-5"><div class="text-xs font-semibold text-slate-500 uppercase">Net VAT Payable</div><div class="mt-2 text-2xl font-bold <?= $summary['net_vat_payable'] >= 0 ? 'text-amber-700' : 'text-green-700' ?>"><?= e(money($summary['net_vat_payable'], $cur)) ?></div><div class="text-xs text-slate-500 mt-1">Output minus Input VAT</div></div>
    <div class="card p-5"><div class="text-xs font-semibold text-slate-500 uppercase">Estimated Net Profit</div><div class="mt-2 text-2xl font-bold <?= $summary['net_profit'] >= 0 ? 'text-green-700' : 'text-red-600' ?>"><?= e(money($summary['net_profit'], $cur)) ?></div><div class="text-xs text-slate-500 mt-1">COGS: <?= e(money($summary['cogs'], $cur)) ?> · Exp: <?= e(money($summary['expenses'], $cur)) ?></div></div>
  </div>
  <div class="card p-5 grid sm:grid-cols-4 gap-4 text-sm">
    <div><div class="text-xs text-slate-500">Business</div><div class="font-semibold"><?= e($biz['name'] ?? '') ?></div></div>
    <div><div class="text-xs text-slate-500">Tax Mode</div><div class="font-semibold"><?= e($biz['tax_registration_type'] ?? 'NONE') ?></div></div>
    <div><div class="text-xs text-slate-500">PAN / VAT #</div><div class="font-mono font-semibold"><?= e($biz['vat_number'] ?: $biz['pan_number'] ?: 'Not set') ?></div></div>
    <div><div class="text-xs text-slate-500">Sequence Integrity</div><div class="font-semibold <?= $seq['intact'] ? 'text-green-700' : 'text-red-600' ?>"><?= $seq['intact'] ? 'INTACT (0 gaps)' : 'CHECK REQUIRED' ?></div></div>
  </div>

<?php elseif ($activeTab === 'sales_register'): ?>
  <div class="card overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex justify-between items-center">
      <h2 class="font-semibold">Sales Register (बिक्री खाता)</h2>
      <a href="<?= url('/app/audit/export/sales') ?>" class="btn btn-secondary btn-sm">Download CSV</a>
    </div>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Invoice #</th><th>Date (BS)</th><th>Customer</th><th class="text-right">Taxable</th><th class="text-right">VAT</th><th class="text-right">Total</th><th>Status</th></tr></thead>
      <tbody>
        <?php foreach ($salesRows as $r): ?>
          <tr>
            <td class="font-mono text-xs font-semibold text-blue-600"><a href="<?= url('/app/sales/' . $r['id']) ?>"><?= e($r['invoice_number'] ?? $r['sale_number']) ?></a></td>
            <td class="text-xs text-slate-500"><?= e(bs_date($r['created_at'])) ?></td>
            <td><?= e($r['customer_name'] ?? 'Walk-in') ?></td>
            <td class="text-right"><?= e(money($r['taxable_amount'], $cur)) ?></td>
            <td class="text-right"><?= e(money($r['vat_amount'], $cur)) ?></td>
            <td class="text-right font-semibold"><?= e(money($r['total'], $cur)) ?></td>
            <td><span class="badge <?= $r['status'] === 'cancelled' ? 'badge-red' : 'badge-green' ?>"><?= e(strtoupper($r['status'])) ?></span></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

<?php elseif ($activeTab === 'purchase_register'): ?>
  <div class="card overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 flex justify-between items-center">
      <h2 class="font-semibold">Purchase Register (खरिद खाता)</h2>
      <a href="<?= url('/app/audit/export/purchases') ?>" class="btn btn-secondary btn-sm">Download CSV</a>
    </div>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Purchase #</th><th>Supplier Inv</th><th>Supplier</th><th>Date (BS)</th><th class="text-right">VAT</th><th class="text-right">Total</th></tr></thead>
      <tbody>
        <?php foreach ($purchaseRows as $r): ?>
          <tr>
            <td class="font-mono text-xs font-semibold"><?= e($r['purchase_number']) ?></td>
            <td class="font-mono text-xs text-slate-500"><?= e($r['supplier_invoice_number'] ?? '—') ?></td>
            <td><?= e($r['supplier_name']) ?></td>
            <td class="text-xs text-slate-500"><?= e(bs_date($r['purchase_date'])) ?></td>
            <td class="text-right"><?= e(money($r['vat_amount'], $cur)) ?></td>
            <td class="text-right font-semibold"><?= e(money($r['total'], $cur)) ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

<?php elseif ($activeTab === 'vat_summary'): ?>
  <div class="card p-6 max-w-2xl space-y-4 text-sm">
    <h2 class="font-bold text-lg text-slate-900">VAT / Tax Summary (Nepal 13%)</h2>
    <div class="flex justify-between py-2 border-b"><span>Taxable Sales Value</span><strong><?= e(money($summary['taxable_sales'], $cur)) ?></strong></div>
    <div class="flex justify-between py-2 border-b"><span>Output VAT Collected (Sales)</span><strong class="text-blue-700"><?= e(money($summary['output_vat'], $cur)) ?></strong></div>
    <div class="flex justify-between py-2 border-b"><span>Taxable Purchase Value</span><strong><?= e(money($summary['taxable_purchases'], $cur)) ?></strong></div>
    <div class="flex justify-between py-2 border-b"><span>Input VAT Claimable (Purchases)</span><strong class="text-green-700"><?= e(money($summary['input_vat'], $cur)) ?></strong></div>
    <div class="flex justify-between py-3 text-base font-extrabold"><span>Net VAT Payable / (Refundable)</span><span class="<?= $summary['net_vat_payable'] >= 0 ? 'text-amber-700' : 'text-green-700' ?>"><?= e(money($summary['net_vat_payable'], $cur)) ?></span></div>
  </div>

<?php elseif ($activeTab === 'customer_ledger'): ?>
  <div class="card overflow-hidden"><div class="table-wrap"><table class="data-table">
    <thead><tr><th>Customer</th><th>Phone</th><th>PAN</th><th class="text-right">Outstanding Udhaar</th><th class="text-right">Action</th></tr></thead>
    <tbody>
      <?php foreach ($customers as $c): ?>
        <tr>
          <td class="font-semibold"><?= e($c['name']) ?></td>
          <td><?= e($c['phone'] ?? '—') ?></td>
          <td class="font-mono text-xs"><?= e($c['pan_number'] ?? '—') ?></td>
          <td class="text-right font-bold <?= (float) $c['total_due'] > 0 ? 'text-amber-700' : 'text-green-700' ?>"><?= e(money($c['total_due'], $cur)) ?></td>
          <td class="text-right"><a href="<?= url('/app/customers/' . $c['id']) ?>" class="btn btn-secondary btn-sm">Open Ledger</a></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div></div>

<?php elseif ($activeTab === 'supplier_ledger'): ?>
  <div class="card overflow-hidden"><div class="table-wrap"><table class="data-table">
    <thead><tr><th>Supplier</th><th>PAN / VAT</th><th class="text-right">Total Purchases</th><th class="text-right">Total Paid</th><th class="text-right">Payable</th></tr></thead>
    <tbody>
      <?php foreach ($suppliers as $s): ?>
        <tr>
          <td class="font-semibold"><?= e($s['name']) ?></td>
          <td class="font-mono text-xs"><?= e($s['pan_vat_number'] ?? '—') ?></td>
          <td class="text-right"><?= e(money($s['total_purchases'], $cur)) ?></td>
          <td class="text-right text-green-700"><?= e(money($s['total_paid'], $cur)) ?></td>
          <td class="text-right font-bold text-red-600"><?= e(money($s['outstanding_payable'], $cur)) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div></div>

<?php elseif ($activeTab === 'payment_audit'): ?>
  <div class="card overflow-hidden"><div class="table-wrap"><table class="data-table">
    <thead><tr><th>Date (BS)</th><th>Customer</th><th>Method</th><th>Reference</th><th class="text-right">Amount</th><th>Status</th></tr></thead>
    <tbody>
      <?php foreach ($payments as $p): ?>
        <tr>
          <td class="text-xs text-slate-500"><?= e(bs_date($p['payment_date'])) ?></td>
          <td><?= e($p['customer_name'] ?? 'Walk-in') ?></td>
          <td><span class="badge badge-slate"><?= e($p['payment_method']) ?></span></td>
          <td class="text-xs text-slate-500"><?= e($p['reference_number'] ?? $p['notes'] ?? '—') ?></td>
          <td class="text-right font-semibold text-green-700"><?= e(money($p['amount'], $cur)) ?></td>
          <td><span class="badge badge-green"><?= e($p['status']) ?></span></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div></div>

<?php elseif ($activeTab === 'inventory_cogs'): ?>
  <div class="card overflow-hidden"><div class="table-wrap"><table class="data-table">
    <thead><tr><th>Product</th><th>SKU</th><th class="text-right">Stock Qty</th><th class="text-right">Unit Cost</th><th class="text-right">Inventory Value</th></tr></thead>
    <tbody>
      <?php foreach ($products as $pr): ?>
        <tr>
          <td class="font-medium"><?= e($pr['name']) ?></td>
          <td class="font-mono text-xs"><?= e($pr['sku']) ?></td>
          <td class="text-right"><?= qty($pr['stock_quantity']) ?> <?= e($pr['unit']) ?></td>
          <td class="text-right"><?= e(money($pr['purchase_price'], $cur)) ?></td>
          <td class="text-right font-semibold"><?= e(money((float) $pr['stock_quantity'] * (float) $pr['purchase_price'], $cur)) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table></div></div>

<?php elseif ($activeTab === 'profitability'): ?>
  <div class="card p-6 max-w-2xl space-y-3 text-sm">
    <h2 class="font-bold text-lg text-slate-900">Profitability Statement (P&amp;L Estimate)</h2>
    <div class="flex justify-between py-2 border-b"><span>Net Taxable Revenue</span><strong><?= e(money($summary['taxable_sales'], $cur)) ?></strong></div>
    <div class="flex justify-between py-2 border-b"><span>Less: Cost of Goods Sold (COGS)</span><strong class="text-red-600">-<?= e(money($summary['cogs'], $cur)) ?></strong></div>
    <div class="flex justify-between py-2 border-b bg-slate-50 px-2 rounded"><span><strong>Gross Profit</strong></span><strong class="text-blue-700"><?= e(money($summary['gross_profit'], $cur)) ?></strong></div>
    <div class="flex justify-between py-2 border-b"><span>Less: Sales Returns</span><strong class="text-red-600">-<?= e(money($summary['return_total'], $cur)) ?></strong></div>
    <div class="flex justify-between py-2 border-b"><span>Less: Operating Expenses</span><strong class="text-red-600">-<?= e(money($summary['expenses'], $cur)) ?></strong></div>
    <div class="flex justify-between py-3 text-lg font-extrabold"><span>Net Profit / (Loss)</span><span class="<?= $summary['net_profit'] >= 0 ? 'text-green-700' : 'text-red-600' ?>"><?= e(money($summary['net_profit'], $cur)) ?></span></div>
  </div>

<?php elseif ($activeTab === 'returns'): ?>
  <div class="card overflow-hidden"><div class="table-wrap"><table class="data-table">
    <thead><tr><th>Return #</th><th>Sale #</th><th>Date (BS)</th><th>Method</th><th>Reason</th><th class="text-right">Refund</th></tr></thead>
    <tbody>
      <?php if (empty($returns)): ?>
        <tr><td colspan="6" class="text-center text-slate-400 py-8">No sales returns recorded yet.</td></tr>
      <?php else: foreach ($returns as $rt): ?>
        <tr>
          <td class="font-mono text-xs font-semibold"><?= e($rt['return_number']) ?></td>
          <td class="font-mono text-xs text-blue-600"><?= e($rt['sale_number'] ?? '—') ?></td>
          <td class="text-xs text-slate-500"><?= e(bs_date($rt['return_date'])) ?></td>
          <td><span class="badge badge-amber"><?= e($rt['refund_method']) ?></span></td>
          <td class="text-xs"><?= e($rt['reason']) ?></td>
          <td class="text-right font-bold text-red-600"><?= e(money($rt['total_refund'], $cur)) ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div></div>

<?php elseif ($activeTab === 'cancelled'): ?>
  <div class="card overflow-hidden"><div class="table-wrap"><table class="data-table">
    <thead><tr><th>Sale #</th><th>Invoice #</th><th>Cancelled At</th><th>Reason</th><th class="text-right">Original Total</th></tr></thead>
    <tbody>
      <?php $cancelled = array_filter($salesRows, fn($r) => $r['status'] === 'cancelled'); ?>
      <?php if (empty($cancelled)): ?>
        <tr><td colspan="5" class="text-center text-green-700 py-8">No cancelled documents.</td></tr>
      <?php else: foreach ($cancelled as $c): ?>
        <tr>
          <td class="font-mono text-xs"><?= e($c['sale_number']) ?></td>
          <td class="font-mono text-xs"><?= e($c['invoice_number'] ?? '—') ?></td>
          <td class="text-xs text-slate-500"><?= e($c['cancelled_at'] ?? '—') ?></td>
          <td class="text-xs"><?= e($c['cancel_reason'] ?? '—') ?></td>
          <td class="text-right font-semibold"><?= e(money($c['total'], $cur)) ?></td>
        </tr>
      <?php endforeach; endif; ?>
    </tbody>
  </table></div></div>

<?php elseif ($activeTab === 'sequence_audit'): ?>
  <div class="card p-6 max-w-2xl space-y-4">
    <div class="flex items-center justify-between">
      <h2 class="font-bold text-lg text-slate-900">Invoice Sequence Integrity Audit</h2>
      <span class="badge <?= $seq['intact'] ? 'badge-green' : 'badge-red' ?>"><?= $seq['intact'] ? 'INTACT' : 'ISSUES FOUND' ?></span>
    </div>
    <div class="grid grid-cols-2 gap-4 text-sm">
      <div class="bg-slate-50 p-3 rounded-lg"><div class="text-xs text-slate-500">First Invoice</div><div class="font-mono font-semibold"><?= e($seq['first_number'] ?? 'N/A') ?></div></div>
      <div class="bg-slate-50 p-3 rounded-lg"><div class="text-xs text-slate-500">Last Invoice</div><div class="font-mono font-semibold"><?= e($seq['last_number'] ?? 'N/A') ?></div></div>
      <div class="bg-slate-50 p-3 rounded-lg"><div class="text-xs text-slate-500">Total Issued</div><div class="font-bold"><?= (int) $seq['total_issued'] ?></div></div>
      <div class="bg-slate-50 p-3 rounded-lg"><div class="text-xs text-slate-500">Total Voided</div><div class="font-bold"><?= (int) $seq['total_voided'] ?></div></div>
    </div>
    <div class="text-sm"><strong>Gaps Detected:</strong> <?= empty($seq['gaps']) ? '<span class="text-green-700">None</span>' : e(implode(', ', $seq['gaps'])) ?></div>
    <div class="text-sm"><strong>Duplicates Detected:</strong> <?= empty($seq['duplicates']) ? '<span class="text-green-700">None</span>' : e(implode(', ', $seq['duplicates'])) ?></div>
  </div>

<?php elseif ($activeTab === 'ird_readiness'): ?>
  <div class="card p-6 max-w-2xl space-y-3 text-sm">
    <h2 class="font-bold text-lg text-slate-900">IRD Nepal Readiness Checklist</h2>
    <?php
      $checks = [
          ['PAN / VAT Registration Number configured', !empty($biz['pan_number']) || !empty($biz['vat_number'])],
          ['Sequential Fiscal Year Invoice Numbering active', $seq['total_issued'] > 0 && $seq['intact']],
          ['Immutable Audit Trail logging enabled', count($logs) > 0],
          ['Bikram Sambat (B.S.) Dual Date Support active', true],
          ['MySQL InnoDB Transaction & Foreign Key Integrity', true],
      ];
      foreach ($checks as [$label, $ok]):
    ?>
      <div class="flex items-center justify-between py-2 border-b border-slate-100">
        <span><?= e($label) ?></span>
        <span class="badge <?= $ok ? 'badge-green' : 'badge-amber' ?>"><?= $ok ? 'READY' : 'ACTION NEEDED' ?></span>
      </div>
    <?php endforeach; ?>
  </div>

<?php elseif ($activeTab === 'reconciliation'): ?>
  <div class="card p-6 max-w-2xl space-y-3 text-sm">
    <h2 class="font-bold text-lg text-slate-900">Financial Reconciliation</h2>
    <div class="flex justify-between py-2 border-b"><span>Gross Sales Billed</span><strong><?= e(money($summary['gross_sales'], $cur)) ?></strong></div>
    <div class="flex justify-between py-2 border-b"><span>Total Paid on Sales</span><strong class="text-green-700"><?= e(money($summary['paid_sales'], $cur)) ?></strong></div>
    <div class="flex justify-between py-2 border-b"><span>Total Due on Sales (Udhaar)</span><strong class="text-amber-700"><?= e(money($summary['due_sales'], $cur)) ?></strong></div>
    <?php $diff = round($summary['gross_sales'] - ($summary['paid_sales'] + $summary['due_sales']), 2); ?>
    <div class="flex justify-between py-2 font-bold"><span>Variance (should be 0.00)</span><span class="<?= abs($diff) < 0.01 ? 'text-green-700' : 'text-red-600' ?>"><?= e(money($diff, $cur)) ?></span></div>
  </div>

<?php elseif ($activeTab === 'export_center'): ?>
  <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
    <?php
      $exports = [
          ['sales', 'Sales Register CSV', 'All sales, tax invoices, VAT, BS dates & status'],
          ['purchases', 'Purchase Register CSV', 'Supplier bills, input VAT & payables'],
          ['customers', 'Customer Ledger CSV', 'Customer directory, PAN & Udhaar dues'],
          ['suppliers', 'Supplier Ledger CSV', 'Suppliers, purchases, paid & payables'],
          ['products', 'Inventory Valuation CSV', 'Products, SKU, stock qty, cost & retail price'],
          ['expenses', 'Expenses Report CSV', 'All operating expenses by category'],
      ];
      foreach ($exports as [$slug, $title, $desc]):
    ?>
      <div class="card p-5 flex flex-col justify-between">
        <div>
          <h3 class="font-semibold text-slate-900"><?= e($title) ?></h3>
          <p class="text-xs text-slate-500 mt-1"><?= e($desc) ?></p>
        </div>
        <a href="<?= url('/app/audit/export/' . $slug) ?>" class="btn btn-secondary btn-sm mt-4 w-full">
          <i data-lucide="download" class="w-4 h-4"></i> Download CSV
        </a>
      </div>
    <?php endforeach; ?>
  </div>

<?php else: /* audit_trail */ ?>
  <div class="card overflow-hidden">
    <div class="px-5 py-3.5 border-b border-slate-100 font-semibold text-slate-900">Immutable Audit Trail</div>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Date (BS)</th><th>Action</th><th>Entity</th><th>Reference</th><th>User</th><th>Details</th></tr></thead>
      <tbody>
        <?php foreach ($logs as $log): ?>
          <tr>
            <td class="text-xs text-slate-500 whitespace-nowrap"><?= e(bs_date($log['created_at'])) ?></td>
            <td><span class="badge <?= $log['action'] === 'VOID' ? 'badge-red' : ($log['action'] === 'CREATE' ? 'badge-green' : 'badge-blue') ?>"><?= e($log['action']) ?></span></td>
            <td class="text-xs font-medium uppercase text-slate-600"><?= e($log['entity_type']) ?></td>
            <td class="font-mono text-xs"><?= e($log['entity_number'] ?? '—') ?></td>
            <td class="text-xs"><?= e($log['performed_by_name'] ?? 'System') ?></td>
            <td class="text-xs font-mono text-slate-500 max-w-xs truncate"><?= e($log['changes'] ?? '—') ?></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
<?php endif; ?>
