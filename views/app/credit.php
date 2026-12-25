<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Receivables / Udhaar Khata</h1>
    <p class="text-sm text-slate-500">Track pending customer dues and collect payments with FIFO bill settlement.</p>
  </div>
  <div class="card px-4 py-2 bg-amber-50 border-amber-200">
    <div class="text-[11px] font-semibold text-amber-700 uppercase">Total Receivable</div>
    <div class="text-xl font-extrabold text-amber-800"><?= e(money($totalDue, $cur)) ?></div>
  </div>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Customer</th>
          <th>Phone</th>
          <th>Address</th>
          <th class="text-right">Pending Udhaar</th>
          <th class="text-right">Action</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($debtors)): ?>
          <tr><td colspan="5" class="text-center text-green-700 py-10 font-medium">All caught up! No pending Udhaar balances.</td></tr>
        <?php else: ?>
          <?php foreach ($debtors as $c): ?>
            <tr>
              <td class="font-semibold text-slate-900"><?= e($c['name']) ?></td>
              <td><?= e($c['phone'] ?? '—') ?></td>
              <td class="text-xs text-slate-500"><?= e($c['address'] ?? '—') ?></td>
              <td class="text-right font-extrabold text-amber-700"><?= e(money($c['total_due'], $cur)) ?></td>
              <td class="text-right">
                <a href="<?= url('/app/customers/' . $c['id']) ?>" class="btn btn-primary btn-sm">Collect Payment</a>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
