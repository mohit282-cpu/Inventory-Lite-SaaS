<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Party Ledger</h1>
    <p class="text-sm text-slate-600">Unified view of all Customer Receivables (Debtors) and Supplier Payables (Creditors).</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="<?= url('/app/customers') ?>" class="btn btn-secondary btn-sm">Customers</a>
    <a href="<?= url('/app/suppliers') ?>" class="btn btn-secondary btn-sm">Suppliers</a>
  </div>
</div>

<div class="grid sm:grid-cols-2 gap-4 mb-6">
  <div class="card p-5 bg-amber-50/70 border-amber-200">
    <div class="text-xs font-semibold uppercase text-amber-800">Total To Receive (Customers / Udhaar)</div>
    <div class="mt-2 text-2xl font-extrabold text-amber-900"><?= e(money($totalReceivable, $cur)) ?></div>
  </div>
  <div class="card p-5 bg-red-50/70 border-red-200">
    <div class="text-xs font-semibold uppercase text-red-800">Total To Pay (Suppliers)</div>
    <div class="mt-2 text-2xl font-extrabold text-red-900"><?= e(money($totalPayable, $cur)) ?></div>
  </div>
</div>

<div class="grid lg:grid-cols-2 gap-6">
  <div class="card overflow-hidden">
    <div class="px-5 py-3.5 border-b font-semibold text-slate-900">Customer Ledgers (Receivables)</div>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Party</th><th>Phone</th><th class="text-right">Balance</th><th class="text-right">Open</th></tr></thead>
      <tbody>
        <?php foreach ($customers as $c): ?>
          <tr>
            <td class="font-semibold text-slate-900"><?= e($c['name']) ?></td>
            <td class="text-xs text-slate-600"><?= e($c['phone'] ?? '—') ?></td>
            <td class="text-right font-bold <?= (float) $c['total_due'] > 0 ? 'text-amber-700' : 'text-green-700' ?>"><?= e(money($c['total_due'], $cur)) ?></td>
            <td class="text-right"><a href="<?= url('/app/customers/' . $c['id']) ?>" class="btn btn-secondary btn-sm">Ledger</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>

  <div class="card overflow-hidden">
    <div class="px-5 py-3.5 border-b font-semibold text-slate-900">Supplier Ledgers (Payables)</div>
    <div class="table-wrap"><table class="data-table">
      <thead><tr><th>Party</th><th>PAN/VAT</th><th class="text-right">Payable</th><th class="text-right">Open</th></tr></thead>
      <tbody>
        <?php foreach ($suppliers as $s): ?>
          <tr>
            <td class="font-semibold text-slate-900"><?= e($s['name']) ?></td>
            <td class="font-mono text-xs text-slate-600"><?= e($s['pan_vat_number'] ?? '—') ?></td>
            <td class="text-right font-bold <?= (float) $s['outstanding_payable'] > 0 ? 'text-red-700' : 'text-green-700' ?>"><?= e(money($s['outstanding_payable'], $cur)) ?></td>
            <td class="text-right"><a href="<?= url('/app/suppliers') ?>" class="btn btn-secondary btn-sm">Pay</a></td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table></div>
  </div>
</div>
