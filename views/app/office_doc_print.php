<?php $biz = \App\Core\Auth::business(); ?>
<div class="no-print flex items-center justify-between mb-5">
  <h1 class="text-xl font-bold text-slate-900"><?= e($doc['subject']) ?></h1>
  <div class="flex gap-2">
    <button type="button" onclick="window.print()" class="btn btn-primary btn-sm"><i data-lucide="printer" class="w-4 h-4"></i> Print A4</button>
    <a href="<?= url('/app/' . match($doc['doc_type']) { 'PROPOSAL' => 'proposals', 'MEMO' => 'memos', default => 'letterhead' }) ?>" class="btn btn-secondary btn-sm">Back</a>
  </div>
</div>

<div class="print-only-full card max-w-3xl mx-auto p-10 bg-white text-slate-900">
  <!-- Official Letterhead Header -->
  <div class="flex items-start justify-between border-b-2 border-blue-700 pb-5 mb-6">
    <div>
      <div class="text-2xl font-extrabold tracking-tight text-slate-900"><?= e($biz['name'] ?? '') ?></div>
      <?php if (!empty($biz['address'])): ?><div class="text-sm text-slate-600 mt-1"><?= e($biz['address']) ?></div><?php endif; ?>
      <?php if (!empty($biz['phone']) || !empty($biz['email'])): ?>
        <div class="text-xs text-slate-600 mt-0.5"><?= e($biz['phone'] ?? '') ?> <?= !empty($biz['email']) ? '· ' . e($biz['email']) : '' ?></div>
      <?php endif; ?>
    </div>
    <div class="text-right text-xs text-slate-600">
      <?php if (!empty($biz['pan_number']) || !empty($biz['vat_number'])): ?>
        <div class="font-bold text-slate-900"><?= e($biz['tax_registration_type']) ?> No: <?= e($biz['vat_number'] ?: $biz['pan_number']) ?></div>
      <?php endif; ?>
      <div class="mt-2 font-semibold uppercase text-blue-700"><?= e($doc['doc_type']) ?></div>
    </div>
  </div>

  <!-- Ref & Date -->
  <div class="flex justify-between text-xs mb-6">
    <div><strong>Ref No.:</strong> <span class="font-mono"><?= e($doc['ref_number'] ?? '—') ?></span></div>
    <div><strong>Date:</strong> <?= e(bs_date($doc['doc_date'], 'medium')) ?> BS (<?= e($doc['doc_date']) ?> AD)</div>
  </div>

  <?php if (!empty($doc['recipient'])): ?>
    <div class="mb-4 text-sm"><strong>To:</strong> <?= e($doc['recipient']) ?></div>
  <?php endif; ?>

  <div class="mb-6 text-base font-bold underline underline-offset-4">Subject: <?= e($doc['subject']) ?></div>

  <div class="text-sm leading-7 whitespace-pre-line mb-14"><?= e($doc['body']) ?></div>

  <div class="pt-6">
    <div class="border-t border-slate-400 w-52 pt-2 text-sm">
      <div class="font-bold"><?= e($doc['signatory_name'] ?? 'Authorized Signatory') ?></div>
      <div class="text-xs text-slate-600"><?= e($doc['signatory_title'] ?? '') ?></div>
      <div class="text-xs text-slate-600"><?= e($biz['name'] ?? '') ?></div>
    </div>
  </div>
</div>
