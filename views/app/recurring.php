<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Recurring Transactions</h1>
    <p class="text-sm text-slate-600">Automate repeating rent, internet, utilities, subscriptions, and regular income.</p>
  </div>
  <button type="button" data-modal-open="addRecModal" class="btn btn-primary btn-sm">
    <i data-lucide="plus" class="w-4 h-4"></i> Add Recurring Rule
  </button>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr><th>Type</th><th>Title</th><th>Category</th><th>Frequency</th><th>Next Due (BS)</th><th class="text-right">Amount</th><th>Status</th><th class="text-right">Action</th></tr>
      </thead>
      <tbody>
        <?php if (empty($items)): ?>
          <tr><td colspan="8" class="text-center text-slate-500 py-10">No recurring rules yet.</td></tr>
        <?php else: foreach ($items as $r): ?>
          <tr>
            <td><span class="badge <?= $r['type'] === 'INCOME' ? 'badge-green' : 'badge-red' ?>"><?= e($r['type']) ?></span></td>
            <td>
              <div class="font-semibold text-slate-900"><?= e($r['title']) ?></div>
              <?php if (!empty($r['notes'])): ?><div class="text-xs text-slate-600"><?= e($r['notes']) ?></div><?php endif; ?>
            </td>
            <td class="text-xs text-slate-600"><?= e($r['category']) ?></td>
            <td class="capitalize text-xs font-medium"><?= e($r['frequency']) ?></td>
            <td class="text-xs text-slate-600 whitespace-nowrap"><?= e(bs_date($r['next_run_date'])) ?></td>
            <td class="text-right font-bold"><?= e(money($r['amount'], $cur)) ?></td>
            <td><span class="badge <?= $r['is_active'] ? 'badge-blue' : 'badge-slate' ?>"><?= $r['is_active'] ? 'Active' : 'Paused' ?></span></td>
            <td class="text-right whitespace-nowrap space-x-1">
              <form method="POST" action="<?= url('/app/recurring/' . $r['id'] . '/post') ?>" class="inline">
                <?= \App\Core\Csrf::field() ?>
                <button type="submit" class="btn btn-primary btn-sm">Post Now</button>
              </form>
              <form method="POST" action="<?= url('/app/recurring/' . $r['id'] . '/toggle') ?>" class="inline">
                <?= \App\Core\Csrf::field() ?>
                <button type="submit" class="btn btn-secondary btn-sm"><?= $r['is_active'] ? 'Pause' : 'Resume' ?></button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div id="addRecModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">New Recurring Rule</h2>
      <button type="button" data-modal-close class="text-slate-500 hover:text-slate-800 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/recurring') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label">Type *</label>
          <select name="type" class="input"><option value="EXPENSE">Expense</option><option value="INCOME">Income</option></select>
        </div>
        <div>
          <label class="label">Frequency *</label>
          <select name="frequency" class="input"><option value="monthly">Monthly</option><option value="weekly">Weekly</option><option value="quarterly">Quarterly</option><option value="yearly">Yearly</option></select>
        </div>
      </div>
      <div><label class="label">Title *</label><input type="text" name="title" required class="input" placeholder="e.g. Shop Rent"></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Category</label><input type="text" name="category" value="Rent" class="input"></div>
        <div><label class="label">Amount (NPR) *</label><input type="number" step="0.01" min="0.01" name="amount" required class="input"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Next Run Date *</label><input type="date" name="next_run_date" value="<?= date('Y-m-d') ?>" required class="input"></div>
        <div>
          <label class="label">Method</label>
          <select name="payment_method" class="input"><option value="bank_transfer">Bank Transfer</option><option value="cash">Cash</option><option value="eSewa">eSewa</option><option value="Khalti">Khalti</option></select>
        </div>
      </div>
      <div><label class="label">Notes</label><input type="text" name="notes" class="input"></div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Rule</button>
      </div>
    </form>
  </div>
</div>
