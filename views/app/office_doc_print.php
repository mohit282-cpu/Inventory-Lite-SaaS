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
  <div class="flex items-start justify-between gap-4 border-b-2 border-zinc-900 pb-5 mb-6">
    <div class="flex items-start gap-4">
      <?php if (!empty($biz['logo_url'])): ?>
        <img src="<?= url('/' . ltrim($biz['logo_url'], '/')) ?>" alt="Logo" class="h-16 w-auto max-w-[140px] object-contain shrink-0">
      <?php endif; ?>
      <div>
        <div class="text-2xl font-extrabold tracking-tight text-slate-900"><?= e($biz['name'] ?? '') ?></div>
        <?php if (!empty($biz['address'])): ?><div class="text-sm text-slate-600 mt-1"><?= e($biz['address']) ?></div><?php endif; ?>
        <?php if (!empty($biz['phone']) || !empty($biz['email'])): ?>
          <div class="text-xs text-slate-600 mt-0.5"><?= e($biz['phone'] ?? '') ?> <?= !empty($biz['email']) ? '· ' . e($biz['email']) : '' ?></div>
        <?php endif; ?>
      </div>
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

  <?php
    $rawBody = (string) ($doc['body'] ?? '');
    if (preg_match('/<(h[1-3]|p|ul|ol|li|table|strong|em|u|s|blockquote|hr|br)\b/i', $rawBody)) {
        // Safely allow formatting HTML while stripping dangerous tags & event handlers
        $safeBody = strip_tags($rawBody, '<h1><h2><h3><p><br><strong><b><em><i><u><s><ul><ol><li><blockquote><hr><table><thead><tbody><tr><th><td><div><span>');
        $safeBody = preg_replace('/\s+on\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $safeBody);
        $safeBody = preg_replace('/javascript:/i', '', $safeBody);
        echo '<div class="doc-rich-body text-sm leading-7 mb-14">' . $safeBody . '</div>';
    } else {
        echo '<div class="text-sm leading-7 whitespace-pre-line mb-14">' . e($rawBody) . '</div>';
    }
  ?>
  <style>
    .doc-rich-body h1 { font-size: 1.5rem; font-weight: 800; margin: 0 0 0.75rem; color: #0f172a; }
    .doc-rich-body h2 { font-size: 1.125rem; font-weight: 700; margin: 1.1rem 0 0.45rem; color: #0f172a; }
    .doc-rich-body h3 { font-size: 1rem; font-weight: 600; margin: 0.9rem 0 0.35rem; color: #1e293b; }
    .doc-rich-body p { margin: 0.45rem 0; }
    .doc-rich-body ul { list-style: disc; padding-left: 1.5rem; margin: 0.45rem 0; }
    .doc-rich-body ol { list-style: decimal; padding-left: 1.5rem; margin: 0.45rem 0; }
    .doc-rich-body blockquote { border-left: 3px solid #2563eb; padding-left: 0.9rem; color: #475569; margin: 0.6rem 0; }
    .doc-rich-body table { width: 100%; border-collapse: collapse; margin: 0.75rem 0; }
    .doc-rich-body td, .doc-rich-body th { border: 1px solid #cbd5e1; padding: 0.45rem 0.65rem; text-align: left; }
    .doc-rich-body hr { border-top: 1px solid #cbd5e1; margin: 1rem 0; }
  </style>

  <div class="pt-6 flex items-end gap-10">
    <div>
      <?php if (!empty($biz['signature_url'])): ?>
        <img src="<?= url('/' . ltrim($biz['signature_url'], '/')) ?>" alt="Signature" class="h-24 w-auto max-w-[240px] object-contain mb-1.5">
      <?php endif; ?>
      <div class="border-t border-slate-400 w-60 pt-2 text-sm">
        <div class="font-bold"><?= e($doc['signatory_name'] ?? 'Authorized Signatory') ?></div>
        <div class="text-xs text-slate-600"><?= e($doc['signatory_title'] ?? '') ?></div>
        <div class="text-xs text-slate-600"><?= e($biz['name'] ?? '') ?></div>
      </div>
    </div>
    <?php if (!empty($biz['stamp_url'])): ?>
      <div class="text-center">
        <img src="<?= url('/' . ltrim($biz['stamp_url'], '/')) ?>" alt="Company Stamp" class="h-28 w-auto max-w-[180px] object-contain">
      </div>
    <?php endif; ?>
  </div>
</div>
