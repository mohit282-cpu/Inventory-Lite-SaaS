<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex items-center justify-between mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Tax Invoices</h1>
    <p class="text-sm text-slate-500">Sequential fiscal-year invoices ready for A4 &amp; thermal printing.</p>
  </div>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Invoice #</th>
          <th>FY</th>
          <th>Customer</th>
          <th>Issue Date (BS)</th>
          <th class="text-right">VAT</th>
          <th class="text-right">Total</th>
          <th>Status</th>
          <th class="text-right">Print</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($invoices)): ?>
          <tr><td colspan="8" class="text-center text-slate-400 py-10">No invoices issued yet.</td></tr>
        <?php else: ?>
          <?php foreach ($invoices as $inv): ?>
            <tr>
              <td class="font-mono text-xs font-semibold text-blue-600"><a href="<?= url('/app/invoices/' . $inv['id']) ?>" class="hover:underline"><?= e($inv['invoice_number']) ?></a></td>
              <td class="text-xs text-slate-500"><?= e($inv['fiscal_year']) ?></td>
              <td><?= e($inv['customer_name'] ?? 'Walk-in') ?></td>
              <td class="text-xs text-slate-500"><?= e(bs_date($inv['issue_date'])) ?></td>
              <td class="text-right text-xs"><?= e(money($inv['vat_amount'], $cur)) ?></td>
              <td class="text-right font-semibold"><?= e(money($inv['total'], $cur)) ?></td>
              <td><span class="badge <?= $inv['status'] === 'VOIDED' ? 'badge-red' : 'badge-green' ?>"><?= e($inv['status']) ?></span></td>
              <td class="text-right"><a href="<?= url('/app/invoices/' . $inv['id']) ?>" class="btn btn-secondary btn-sm">Open Bill</a></td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
