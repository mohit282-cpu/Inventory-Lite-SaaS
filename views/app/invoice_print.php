<?php
$biz = \App\Core\Auth::business();
$cur = $biz['currency'] ?? 'NPR';
$isThermal = ($_GET['mode'] ?? '') === 'thermal';
?>
<div class="no-print flex flex-wrap items-center justify-between gap-3 mb-5">
  <div>
    <?php if (!empty($_GET['new'])): ?>
      <span class="badge badge-green mb-1">Sale Completed Successfully</span>
    <?php endif; ?>
    <h1 class="text-xl font-bold text-slate-900">Invoice <?= e($invoice['invoice_number']) ?></h1>
  </div>
  <div class="flex flex-wrap items-center gap-2">
    <a href="<?= url('/app/invoices/' . $invoice['id']) ?>" class="btn <?= !$isThermal ? 'btn-primary' : 'btn-secondary' ?> btn-sm">A4 Tax Invoice</a>
    <a href="<?= url('/app/invoices/' . $invoice['id'] . '?mode=thermal') ?>" class="btn <?= $isThermal ? 'btn-primary' : 'btn-secondary' ?> btn-sm">80mm Thermal</a>
    <button type="button" onclick="window.print()" class="btn btn-secondary btn-sm"><i data-lucide="printer" class="w-4 h-4"></i> Print</button>
    <a href="<?= url('/app/sales/new') ?>" class="btn btn-secondary btn-sm">New Sale</a>
  </div>
</div>

<div class="print-only-full card mx-auto <?= $isThermal ? 'max-w-[320px] p-4 font-mono text-xs' : 'max-w-3xl p-8 text-sm' ?>">
  <div class="<?= $isThermal ? 'text-center' : 'flex items-start justify-between gap-4' ?> border-b border-dashed border-slate-300 pb-4 mb-4">
    <?php if (!empty($biz['logo_url']) && !$isThermal): ?>
      <img src="<?= url('/' . ltrim($biz['logo_url'], '/')) ?>" alt="Logo" class="h-16 w-auto max-w-[140px] object-contain shrink-0">
    <?php elseif (!empty($biz['logo_url']) && $isThermal): ?>
      <img src="<?= url('/' . ltrim($biz['logo_url'], '/')) ?>" alt="Logo" class="h-10 w-auto max-w-[110px] object-contain mx-auto mb-2">
    <?php endif; ?>
    <div class="<?= $isThermal ? 'text-center' : 'flex-1 text-center' ?>">
      <div class="<?= $isThermal ? 'text-base' : 'text-2xl' ?> font-extrabold text-slate-900"><?= e($biz['name'] ?? '') ?></div>
      <?php if (!empty($biz['address'])): ?><div class="text-slate-600 mt-0.5"><?= e($biz['address']) ?></div><?php endif; ?>
      <?php if (!empty($biz['phone'])): ?><div class="text-slate-600">Tel: <?= e($biz['phone']) ?></div><?php endif; ?>
      <?php if (!empty($biz['pan_number']) || !empty($biz['vat_number'])): ?>
        <div class="font-semibold text-slate-800 mt-1">
          <?= e($biz['tax_registration_type']) ?> No: <?= e($biz['vat_number'] ?: $biz['pan_number']) ?>
        </div>
      <?php endif; ?>
      <div class="mt-2 inline-block px-2.5 py-0.5 rounded bg-slate-100 text-slate-800 font-bold uppercase tracking-wider text-xs">
        <?= (float) $sale['vat_amount'] > 0 ? 'TAX INVOICE (कर बीजक)' : 'SALES BILL' ?>
      </div>
      <?php if ($invoice['status'] === 'VOIDED'): ?>
        <div class="mt-2 text-red-600 font-extrabold uppercase">*** VOIDED / CANCELLED ***</div>
      <?php endif; ?>
    </div>
    <?php if (!empty($biz['logo_url']) && !$isThermal): ?>
      <div class="w-16 shrink-0"></div>
    <?php endif; ?>
  </div>

  <div class="grid <?= $isThermal ? 'grid-cols-1 gap-1' : 'grid-cols-2 gap-4' ?> mb-5 text-xs">
    <div class="space-y-1">
      <div><span class="text-slate-500">Invoice #:</span> <strong><?= e($invoice['invoice_number']) ?></strong></div>
      <div><span class="text-slate-500">Fiscal Year:</span> <strong><?= e($invoice['fiscal_year']) ?></strong></div>
      <div><span class="text-slate-500">Date (BS):</span> <strong><?= e(bs_date($invoice['issue_date'], 'medium')) ?> BS</strong></div>
      <div><span class="text-slate-500">Date (AD):</span> <?= e(date('Y-m-d H:i', strtotime($invoice['issue_date']))) ?></div>
    </div>
    <div class="space-y-1 <?= $isThermal ? '' : 'text-right' ?>">
      <div><span class="text-slate-500">Customer:</span> <strong><?= e($sale['customer_name'] ?? 'Walk-in / Cash Customer') ?></strong></div>
      <?php if (!empty($sale['customer_phone'])): ?><div><span class="text-slate-500">Phone:</span> <?= e($sale['customer_phone']) ?></div><?php endif; ?>
      <?php if (!empty($sale['customer_pan'])): ?><div><span class="text-slate-500">Buyer PAN:</span> <?= e($sale['customer_pan']) ?></div><?php endif; ?>
      <div><span class="text-slate-500">Payment:</span> <strong class="uppercase"><?= e($sale['payment_method']) ?></strong></div>
    </div>
  </div>

  <table class="w-full border-collapse mb-5">
    <thead>
      <tr class="border-y border-slate-300 text-left text-xs uppercase text-slate-600">
        <th class="py-2">#</th>
        <th class="py-2">Description</th>
        <th class="py-2 text-right">Qty</th>
        <th class="py-2 text-right">Rate</th>
        <th class="py-2 text-right">Amount</th>
      </tr>
    </thead>
    <tbody class="divide-y divide-slate-100">
      <?php foreach ($items as $i => $it): ?>
        <tr>
          <td class="py-2 text-slate-500"><?= $i + 1 ?></td>
          <td class="py-2 font-medium text-slate-900"><?= e($it['product_name_snapshot']) ?></td>
          <td class="py-2 text-right"><?= qty($it['quantity']) ?></td>
          <td class="py-2 text-right"><?= number_format((float) $it['unit_price'], 2) ?></td>
          <td class="py-2 text-right font-semibold"><?= number_format((float) $it['total'], 2) ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="ml-auto <?= $isThermal ? 'w-full' : 'w-64' ?> space-y-1.5 border-t border-slate-300 pt-3">
    <div class="flex justify-between"><span class="text-slate-600">Subtotal</span><span><?= e(money($sale['subtotal'], $cur)) ?></span></div>
    <?php if ((float) $sale['discount_amount'] > 0): ?>
      <div class="flex justify-between"><span class="text-slate-600">Discount</span><span>-<?= e(money($sale['discount_amount'], $cur)) ?></span></div>
    <?php endif; ?>
    <?php if ((float) $sale['vat_amount'] > 0): ?>
      <div class="flex justify-between"><span class="text-slate-600">Taxable Amount</span><span><?= e(money($sale['taxable_amount'], $cur)) ?></span></div>
      <div class="flex justify-between"><span class="text-slate-600">VAT (<?= e($sale['vat_rate']) ?>%)</span><span><?= e(money($sale['vat_amount'], $cur)) ?></span></div>
    <?php endif; ?>
    <div class="flex justify-between text-base font-extrabold text-slate-900 border-t border-slate-300 pt-2">
      <span>Grand Total</span>
      <span><?= e(money($sale['total'], $cur)) ?></span>
    </div>
    <div class="flex justify-between text-xs"><span class="text-slate-500">Paid</span><span><?= e(money($sale['paid_amount'], $cur)) ?></span></div>
    <?php if ((float) $sale['due_amount'] > 0): ?>
      <div class="flex justify-between text-xs font-bold text-amber-700"><span>Udhaar Due</span><span><?= e(money($sale['due_amount'], $cur)) ?></span></div>
    <?php endif; ?>
  </div>

  <?php if (!$isThermal && (!empty($biz['stamp_url']) || !empty($biz['signature_url']))): ?>
    <div class="mt-8 flex items-end justify-end gap-8">
      <?php if (!empty($biz['stamp_url'])): ?>
        <div class="text-center">
          <img src="<?= url('/' . ltrim($biz['stamp_url'], '/')) ?>" alt="Stamp" class="h-28 w-auto max-w-[180px] object-contain mx-auto">
          <div class="text-xs text-slate-600 mt-1">Company Stamp</div>
        </div>
      <?php endif; ?>
      <div class="text-center">
        <?php if (!empty($biz['signature_url'])): ?>
          <img src="<?= url('/' . ltrim($biz['signature_url'], '/')) ?>" alt="Signature" class="h-24 w-auto max-w-[240px] object-contain mx-auto mb-1.5">
        <?php else: ?>
          <div class="h-16"></div>
        <?php endif; ?>
        <div class="border-t border-slate-400 pt-1 text-xs font-semibold text-slate-700 px-6">Authorized Signatory</div>
      </div>
    </div>
  <?php endif; ?>

  <?php if (!empty($biz['invoice_footer'])): ?>
    <div class="mt-6 pt-4 border-t border-dashed border-slate-300 text-center text-xs text-slate-500">
      <?= e($biz['invoice_footer']) ?>
    </div>
  <?php endif; ?>
</div>
