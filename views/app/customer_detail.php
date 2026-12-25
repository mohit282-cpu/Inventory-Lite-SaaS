<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900"><?= e($customer['name']) ?></h1>
    <p class="text-sm text-slate-500"><?= e($customer['phone'] ?? 'No phone') ?> · <?= e($customer['address'] ?? 'No address') ?></p>
  </div>
  <a href="<?= url('/app/customers') ?>" class="btn btn-secondary btn-sm">Back to Customers</a>
</div>

<div class="grid lg:grid-cols-3 gap-6">
  <div class="card p-5 space-y-4">
    <div>
      <div class="text-xs font-semibold text-slate-500 uppercase">Outstanding Udhaar Due</div>
      <div class="mt-1 text-3xl font-extrabold <?= (float) $customer['total_due'] > 0 ? 'text-amber-700' : 'text-green-700' ?>">
        <?= e(money($customer['total_due'], $cur)) ?>
      </div>
    </div>

    <form method="POST" action="<?= url('/app/customers/' . $customer['id'] . '/payment') ?>" class="pt-4 border-t border-slate-100 space-y-3">
      <?= \App\Core\Csrf::field() ?>
      <div class="font-semibold text-sm text-slate-900">Record Udhaar Payment</div>
      <div>
        <label class="label">Amount (NPR)</label>
        <input type="number" step="0.01" min="0.01" name="amount" required class="input" value="<?= (float) $customer['total_due'] > 0 ? (float) $customer['total_due'] : '' ?>">
      </div>
      <div>
        <label class="label">Method</label>
        <select name="payment_method" class="input">
          <option value="cash">Cash</option>
          <option value="eSewa">eSewa</option>
          <option value="Khalti">Khalti</option>
          <option value="bank_transfer">Bank Transfer</option>
          <option value="card">Card</option>
        </select>
      </div>
      <div>
        <label class="label">Reference / Note</label>
        <input type="text" name="notes" class="input" placeholder="e.g. Partial settlement">
      </div>
      <button type="submit" class="btn btn-primary w-full">Save Payment</button>
    </form>
  </div>

  <div class="lg:col-span-2 space-y-5">
    <div class="card overflow-hidden">
      <div class="px-5 py-3.5 border-b border-slate-100 font-semibold text-slate-900">Sales History</div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Sale #</th><th>Date (BS)</th><th class="text-right">Total</th><th class="text-right">Due</th><th>Status</th></tr></thead>
          <tbody>
            <?php if (empty($sales)): ?>
              <tr><td colspan="5" class="text-center text-slate-400 py-6">No sales for this customer yet.</td></tr>
            <?php else: ?>
              <?php foreach ($sales as $s): ?>
                <tr>
                  <td><a href="<?= url('/app/sales/' . $s['id']) ?>" class="font-mono text-xs font-semibold text-zinc-900 underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900"><?= e($s['sale_number']) ?></a></td>
                  <td class="text-xs text-slate-500"><?= e(bs_date($s['created_at'])) ?></td>
                  <td class="text-right font-semibold"><?= e(money($s['total'], $cur)) ?></td>
                  <td class="text-right <?= (float) $s['due_amount'] > 0 ? 'text-amber-700 font-bold' : 'text-slate-400' ?>"><?= e(money($s['due_amount'], $cur)) ?></td>
                  <td><span class="badge <?= $s['status'] === 'cancelled' ? 'badge-red' : ((float) $s['due_amount'] > 0 ? 'badge-amber' : 'badge-green') ?>"><?= $s['status'] === 'cancelled' ? 'Cancelled' : ((float) $s['due_amount'] > 0 ? 'Due' : 'Paid') ?></span></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card overflow-hidden">
      <div class="px-5 py-3.5 border-b border-slate-100 font-semibold text-slate-900">Payments Received</div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Date (BS)</th><th>Method</th><th>Notes</th><th class="text-right">Amount</th></tr></thead>
          <tbody>
            <?php if (empty($payments)): ?>
              <tr><td colspan="4" class="text-center text-slate-400 py-6">No payments yet.</td></tr>
            <?php else: ?>
              <?php foreach ($payments as $p): ?>
                <tr>
                  <td class="text-xs text-slate-500"><?= e(bs_date($p['payment_date'])) ?></td>
                  <td><span class="badge badge-slate"><?= e($p['payment_method']) ?></span></td>
                  <td class="text-xs text-slate-600"><?= e($p['notes'] ?? '—') ?></td>
                  <td class="text-right font-semibold text-green-700"><?= e(money($p['amount'], $cur)) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>
