<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Sales &amp; Invoices</h1>
    <p class="text-sm text-slate-500">All bills, payment statuses, and quick invoice printing.</p>
  </div>
  <a href="<?= url('/app/sales/new') ?>" class="btn btn-primary btn-sm">
    <i data-lucide="plus" class="w-4 h-4"></i> New POS Sale
  </a>
</div>

<form method="GET" class="card p-3 mb-4 flex flex-col sm:flex-row gap-2.5">
  <input type="text" name="q" value="<?= e($search ?? '') ?>" class="input flex-1" placeholder="Search sale #, customer name...">
  <select name="status" class="input sm:w-44">
    <option value="">All Statuses</option>
    <option value="completed" <?= ($status ?? '') === 'completed' ? 'selected' : '' ?>>Completed</option>
    <option value="cancelled" <?= ($status ?? '') === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
  </select>
  <button type="submit" class="btn btn-secondary">Filter</button>
</form>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Sale #</th>
          <th>Invoice #</th>
          <th>Customer</th>
          <th>Date (BS)</th>
          <th>Method</th>
          <th class="text-right">Total</th>
          <th class="text-right">Due</th>
          <th>Status</th>
          <th class="text-right">Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($sales)): ?>
          <tr><td colspan="9" class="text-center text-slate-400 py-10">No sales found.</td></tr>
        <?php else: ?>
          <?php foreach ($sales as $s): ?>
            <tr>
              <td><a href="<?= url('/app/sales/' . $s['id']) ?>" class="font-mono text-xs font-semibold text-zinc-900 underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900"><?= e($s['sale_number']) ?></a></td>
              <td class="font-mono text-xs text-slate-500"><?= e($s['invoice_number'] ?? '—') ?></td>
              <td><?= e($s['customer_name'] ?? 'Walk-in') ?></td>
              <td class="text-xs text-slate-500"><?= e(bs_date($s['created_at'])) ?></td>
              <td><span class="badge badge-slate"><?= e($s['payment_method']) ?></span></td>
              <td class="text-right font-semibold"><?= e(money($s['total'], $cur)) ?></td>
              <td class="text-right <?= (float) $s['due_amount'] > 0 ? 'text-amber-700 font-semibold' : 'text-slate-400' ?>"><?= e(money($s['due_amount'], $cur)) ?></td>
              <td>
                <?php if ($s['status'] === 'cancelled'): ?>
                  <span class="badge badge-red">Cancelled</span>
                <?php elseif ((float) $s['due_amount'] > 0): ?>
                  <span class="badge badge-amber">Due</span>
                <?php else: ?>
                  <span class="badge badge-green">Paid</span>
                <?php endif; ?>
              </td>
              <td class="text-right whitespace-nowrap space-x-1">
                <a href="<?= url('/app/sales/' . $s['id']) ?>" class="btn btn-secondary btn-sm">View</a>
                <?php if (!empty($s['invoice_id'])): ?>
                  <a href="<?= url('/app/invoices/' . $s['invoice_id']) ?>" class="btn btn-secondary btn-sm">Bill</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>
