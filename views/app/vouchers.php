<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Vouchers &amp; Cash / Bank</h1>
    <p class="text-sm text-slate-500">Payment, Receipt, Journal &amp; Contra vouchers with automatic TDS and account balance updates.</p>
  </div>
  <div class="flex items-center gap-2">
    <button type="button" data-modal-open="addAccountModal" class="btn btn-secondary btn-sm">
      <i data-lucide="landmark" class="w-4 h-4"></i> Add Account
    </button>
    <button type="button" data-modal-open="addVoucherModal" class="btn btn-primary btn-sm">
      <i data-lucide="plus" class="w-4 h-4"></i> New Voucher
    </button>
  </div>
</div>

<!-- Cash / Bank / Wallet Account Cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <?php foreach ($accounts as $a): ?>
    <div class="card p-4">
      <div class="flex items-center justify-between">
        <span class="badge <?= $a['type'] === 'cash' ? 'badge-green' : ($a['type'] === 'bank' ? 'badge-blue' : 'badge-amber') ?> uppercase"><?= e($a['type']) ?></span>
        <span class="text-xs text-slate-400"><?= e($a['bank_name'] ?? '') ?></span>
      </div>
      <div class="mt-2 font-semibold text-slate-900 truncate"><?= e($a['name']) ?></div>
      <div class="mt-1 text-xl font-extrabold text-slate-900"><?= e(money($a['current_balance'], $cur)) ?></div>
      <?php if (!empty($a['account_number'])): ?>
        <div class="text-[11px] font-mono text-slate-400 mt-0.5"><?= e($a['account_number']) ?></div>
      <?php endif; ?>
    </div>
  <?php endforeach; ?>
</div>

<!-- Voucher Filter -->
<div class="flex flex-wrap gap-1.5 mb-4">
  <?php foreach (['' => 'All Vouchers', 'PAYMENT' => 'Payment', 'RECEIPT' => 'Receipt', 'JOURNAL' => 'Journal', 'CONTRA' => 'Contra'] as $k => $lbl): ?>
    <a href="<?= url('/app/vouchers' . ($k ? '?type=' . $k : '')) ?>" class="btn btn-sm <?= ($filterType ?? '') === $k ? 'btn-primary' : 'btn-secondary' ?>"><?= e($lbl) ?></a>
  <?php endforeach; ?>
</div>

<!-- Vouchers Table -->
<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Voucher #</th>
          <th>Type</th>
          <th>Date (BS)</th>
          <th>Account</th>
          <th>Party / Narration</th>
          <th class="text-right">Amount</th>
          <th class="text-right">TDS</th>
          <th class="text-right">Net</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($vouchers)): ?>
          <tr><td colspan="8" class="text-center text-slate-400 py-10">No vouchers recorded yet.</td></tr>
        <?php else: foreach ($vouchers as $v): ?>
          <?php
            $tCls = match ($v['voucher_type']) {
                'PAYMENT' => 'badge-red',
                'RECEIPT' => 'badge-green',
                'CONTRA' => 'badge-blue',
                default => 'badge-amber',
            };
          ?>
          <tr>
            <td class="font-mono text-xs font-semibold text-blue-600"><?= e($v['voucher_number']) ?></td>
            <td><span class="badge <?= $tCls ?>"><?= e($v['voucher_type']) ?></span></td>
            <td class="text-xs text-slate-500 whitespace-nowrap"><?= e(bs_date($v['voucher_date'])) ?></td>
            <td class="text-xs">
              <?= e($v['account_name'] ?? '—') ?>
              <?php if (!empty($v['to_account_name'])): ?>
                <span class="text-slate-400">&rarr;</span> <?= e($v['to_account_name']) ?>
              <?php endif; ?>
            </td>
            <td>
              <div class="text-sm font-medium text-slate-800"><?= e($v['party_name'] ?? $v['category'] ?? '—') ?></div>
              <?php if (!empty($v['narration'])): ?><div class="text-xs text-slate-500"><?= e($v['narration']) ?></div><?php endif; ?>
            </td>
            <td class="text-right"><?= e(money($v['amount'], $cur)) ?></td>
            <td class="text-right text-xs text-slate-500"><?= (float) $v['tds_amount'] > 0 ? e(money($v['tds_amount'], $cur)) : '—' ?></td>
            <td class="text-right font-bold"><?= e(money($v['net_amount'], $cur)) ?></td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Voucher Modal -->
<div id="addVoucherModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">New Voucher Entry</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/vouchers') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label">Voucher Type *</label>
          <select name="voucher_type" id="vType" class="input">
            <option value="PAYMENT">Payment Voucher (-)</option>
            <option value="RECEIPT">Receipt Voucher (+)</option>
            <option value="CONTRA">Contra (Bank/Cash Transfer)</option>
            <option value="JOURNAL">Journal Entry</option>
          </select>
        </div>
        <div><label class="label">Date *</label><input type="date" name="voucher_date" value="<?= date('Y-m-d') ?>" required class="input"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label">From / Main Account</label>
          <select name="account_id" class="input">
            <?php foreach ($accounts as $a): ?>
              <option value="<?= (int) $a['id'] ?>"><?= e($a['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div id="toAccountWrap" class="hidden">
          <label class="label">To Account (Contra)</label>
          <select name="to_account_id" class="input">
            <option value="">Select destination</option>
            <?php foreach ($accounts as $a): ?>
              <option value="<?= (int) $a['id'] ?>"><?= e($a['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Party / Payee</label><input type="text" name="party_name" class="input" placeholder="e.g. Landlord / Vendor"></div>
        <div><label class="label">Category</label><input type="text" name="category" class="input" placeholder="Rent / Salary / Deposit"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Gross Amount (NPR) *</label><input type="number" step="0.01" min="0.01" name="amount" required class="input"></div>
        <div><label class="label">TDS Deducted (NPR)</label><input type="number" step="0.01" min="0" name="tds_amount" value="0" class="input"></div>
      </div>
      <div><label class="label">Narration / Note</label><input type="text" name="narration" class="input" placeholder="Brief description of transaction"></div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Post Voucher</button>
      </div>
    </form>
  </div>
</div>

<!-- Add Account Modal -->
<div id="addAccountModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Add Cash / Bank / Wallet Account</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/accounts') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div><label class="label">Account Name *</label><input type="text" name="name" required class="input" placeholder="e.g. Global IME Bank"></div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label">Type</label>
          <select name="type" class="input">
            <option value="bank">Bank Account</option>
            <option value="cash">Cash</option>
            <option value="wallet">Digital Wallet (eSewa/Khalti)</option>
          </select>
        </div>
        <div><label class="label">Opening Balance</label><input type="number" step="0.01" name="opening_balance" value="0" class="input"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Bank / Provider</label><input type="text" name="bank_name" class="input"></div>
        <div><label class="label">Account #</label><input type="text" name="account_number" class="input font-mono"></div>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Account</button>
      </div>
    </form>
  </div>
</div>

<script>
document.getElementById('vType')?.addEventListener('change', (e) => {
  document.getElementById('toAccountWrap')?.classList.toggle('hidden', e.target.value !== 'CONTRA');
});
</script>
