<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
  <div>
    <div class="flex items-center gap-2">
      <h1 class="text-2xl font-bold font-mono text-slate-900"><?= e($sale['sale_number']) ?></h1>
      <span class="badge <?= $sale['status'] === 'cancelled' ? 'badge-red' : ((float) $sale['due_amount'] > 0 ? 'badge-amber' : 'badge-green') ?>">
        <?= $sale['status'] === 'cancelled' ? 'Cancelled' : ((float) $sale['due_amount'] > 0 ? 'Due Pending' : 'Paid') ?>
      </span>
    </div>
    <p class="text-sm text-slate-500 mt-0.5"><?= e(bs_date($sale['created_at'], 'medium')) ?> BS · <?= e($sale['created_at']) ?></p>
  </div>
  <div class="flex items-center gap-2">
    <?php if (!empty($invoice)): ?>
      <a href="<?= url('/app/invoices/' . $invoice['id']) ?>" class="btn btn-primary btn-sm">
        <i data-lucide="printer" class="w-4 h-4"></i> Print Tax Invoice
      </a>
    <?php endif; ?>
    <a href="<?= url('/app/sales') ?>" class="btn btn-secondary btn-sm">Back to Sales</a>
  </div>
</div>

<div class="grid lg:grid-cols-3 gap-6">
  <div class="lg:col-span-2 space-y-5">
    <div class="card overflow-hidden">
      <div class="px-5 py-3.5 border-b border-slate-100 font-semibold text-slate-900">Line Items</div>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th>Item</th>
              <th class="text-right">Qty</th>
              <th class="text-right">Unit Price</th>
              <th class="text-right">Line Total</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($items as $it): ?>
              <tr>
                <td class="font-medium"><?= e($it['product_name_snapshot']) ?></td>
                <td class="text-right"><?= qty($it['quantity']) ?> <?= e($it['unit_snapshot']) ?></td>
                <td class="text-right"><?= e(money($it['unit_price'], $cur)) ?></td>
                <td class="text-right font-semibold"><?= e(money($it['total'], $cur)) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>

    <div class="card overflow-hidden">
      <div class="px-5 py-3.5 border-b border-slate-100 font-semibold text-slate-900">Payment History</div>
      <div class="table-wrap">
        <table class="data-table">
          <thead><tr><th>Date (BS)</th><th>Method</th><th>Ref / Notes</th><th class="text-right">Amount</th></tr></thead>
          <tbody>
            <?php if (empty($payments)): ?>
              <tr><td colspan="4" class="text-center text-slate-400 py-6">No payments recorded yet.</td></tr>
            <?php else: ?>
              <?php foreach ($payments as $p): ?>
                <tr>
                  <td class="text-xs"><?= e(bs_date($p['payment_date'])) ?></td>
                  <td><span class="badge badge-slate"><?= e($p['payment_method']) ?></span></td>
                  <td class="text-xs text-slate-600"><?= e($p['notes'] ?? $p['reference_number'] ?? '—') ?></td>
                  <td class="text-right font-semibold text-green-700"><?= e(money($p['amount'], $cur)) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="space-y-5">
    <div class="card p-5 space-y-2.5 text-sm">
      <div class="font-semibold text-slate-900 pb-2 border-b border-slate-100">Bill Summary</div>
      <div class="flex justify-between"><span class="text-slate-500">Customer</span><span class="font-medium"><?= e($sale['customer_name'] ?? 'Walk-in') ?></span></div>
      <div class="flex justify-between"><span class="text-slate-500">Invoice #</span><span class="font-mono text-xs"><?= e($invoice['invoice_number'] ?? '—') ?></span></div>
      <div class="flex justify-between"><span class="text-slate-500">Subtotal</span><span><?= e(money($sale['subtotal'], $cur)) ?></span></div>
      <div class="flex justify-between"><span class="text-slate-500">Discount</span><span>-<?= e(money($sale['discount_amount'], $cur)) ?></span></div>
      <div class="flex justify-between"><span class="text-slate-500">VAT (<?= e($sale['vat_rate']) ?>%)</span><span><?= e(money($sale['vat_amount'], $cur)) ?></span></div>
      <div class="flex justify-between text-base font-bold pt-2 border-t border-slate-200"><span>Grand Total</span><span><?= e(money($sale['total'], $cur)) ?></span></div>
      <div class="flex justify-between text-green-700"><span>Paid</span><span class="font-semibold"><?= e(money($sale['paid_amount'], $cur)) ?></span></div>
      <div class="flex justify-between text-amber-700"><span>Due (Udhaar)</span><span class="font-bold"><?= e(money($sale['due_amount'], $cur)) ?></span></div>
    </div>

    <?php if ($sale['status'] !== 'cancelled' && \App\Core\Auth::can(['owner', 'admin'])): ?>
      <div class="card p-5">
        <div class="font-semibold text-amber-700 text-sm mb-2">Record Sales Return</div>
        <p class="text-xs text-slate-500 mb-3">Restores stock &amp; logs a return entry in Audit &amp; Compliance.</p>
        <form method="POST" action="<?= url('/app/sales/' . $sale['id'] . '/return') ?>" class="space-y-2.5">
          <?= \App\Core\Csrf::field() ?>
          <select name="sale_item_id" class="input text-xs" required>
            <?php foreach ($items as $it): ?>
              <option value="<?= (int) $it['id'] ?>"><?= e($it['product_name_snapshot']) ?> (Sold: <?= qty($it['quantity']) ?>)</option>
            <?php endforeach; ?>
          </select>
          <div class="grid grid-cols-2 gap-2">
            <input type="number" step="0.01" min="0.01" name="quantity" required value="1" placeholder="Qty" class="input text-xs">
            <select name="refund_method" class="input text-xs">
              <option value="cash">Cash Refund</option>
              <option value="credit_adjustment">Adjust Udhaar</option>
              <option value="bank_transfer">Bank Transfer</option>
            </select>
          </div>
          <input type="text" name="reason" required placeholder="Return reason" class="input text-xs">
          <button type="submit" class="btn btn-secondary btn-sm w-full border-amber-300 text-amber-800 hover:bg-amber-50">Process Return</button>
        </form>
      </div>

      <div class="card p-5">
        <div class="font-semibold text-red-700 text-sm mb-2">Cancel Sale &amp; Void Bill</div>
        <p class="text-xs text-slate-500 mb-3">Restores stock quantities, reverses customer Udhaar due, and marks the invoice VOIDED.</p>
        <form method="POST" action="<?= url('/app/sales/' . $sale['id'] . '/cancel') ?>" data-confirm="Cancel this sale and restore stock?">
          <?= \App\Core\Csrf::field() ?>
          <input type="text" name="reason" required placeholder="Reason for cancellation" class="input text-xs mb-2.5">
          <button type="submit" class="btn btn-danger btn-sm w-full">Cancel Sale</button>
        </form>
      </div>
    <?php endif; ?>
  </div>
</div>
