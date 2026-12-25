<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">SaaS Billing &amp; Payments</h1>
    <p class="text-sm text-slate-500">Track subscription revenue collected from tenant businesses via eSewa, Khalti, Bank or Cash.</p>
  </div>
  <div class="flex items-center gap-3">
    <div class="text-right">
      <div class="text-[10px] font-semibold uppercase text-slate-500">Total Revenue</div>
      <div class="text-lg font-extrabold text-green-700"><?= e(money($totalRevenue, 'NPR')) ?></div>
    </div>
    <button type="button" data-modal-open="recordSaasPayModal" class="btn btn-primary btn-sm">
      <i data-lucide="plus" class="w-4 h-4"></i> Record Payment
    </button>
  </div>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Date</th>
          <th>Tenant / Business</th>
          <th>Method</th>
          <th>Reference</th>
          <th>Notes</th>
          <th class="text-right">Amount</th>
          <th>Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($payments)): ?>
          <tr><td colspan="7" class="text-center text-slate-400 py-10">No SaaS payments recorded yet.</td></tr>
        <?php else: foreach ($payments as $p): ?>
          <tr>
            <td class="text-xs text-slate-500 whitespace-nowrap"><?= e(date('Y-m-d H:i', strtotime($p['paid_at']))) ?></td>
            <td class="font-semibold text-slate-900"><a href="<?= url('/admin/tenants/' . $p['business_id']) ?>" class="text-zinc-900 underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900"><?= e($p['business_name']) ?></a></td>
            <td><span class="badge badge-slate"><?= e($p['payment_method']) ?></span></td>
            <td class="font-mono text-xs text-slate-500"><?= e($p['reference_number'] ?? '—') ?></td>
            <td class="text-xs text-slate-500"><?= e($p['notes'] ?? '—') ?></td>
            <td class="text-right font-bold text-green-700"><?= e(money($p['amount'], 'NPR')) ?></td>
            <td><span class="badge badge-green uppercase"><?= e($p['status']) ?></span></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div id="recordSaasPayModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Record SaaS Subscription Payment</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/admin/payments') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div>
        <label class="label">Tenant / Business *</label>
        <select name="business_id" required class="input">
          <?php foreach ($businesses as $b): ?>
            <option value="<?= (int) $b['id'] ?>"><?= e($b['name']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Amount (NPR) *</label><input type="number" step="0.01" min="0.01" name="amount" required class="input"></div>
        <div>
          <label class="label">Payment Method</label>
          <select name="payment_method" class="input">
            <option value="eSewa">eSewa</option>
            <option value="Khalti">Khalti</option>
            <option value="bank_transfer">Bank Transfer</option>
            <option value="cash">Cash</option>
            <option value="card">Card</option>
          </select>
        </div>
      </div>
      <div><label class="label">Reference Number</label><input type="text" name="reference_number" class="input font-mono" placeholder="ESW-XXXX / Bank ref"></div>
      <div><label class="label">Notes</label><input type="text" name="notes" class="input" placeholder="e.g. Poush 2083 renewal"></div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Payment</button>
      </div>
    </form>
  </div>
</div>
