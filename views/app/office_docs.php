<?php
$docLabels = [
    'PROPOSAL' => ['title' => 'Proposal Writer', 'sub' => 'Create and print professional business proposals for clients.', 'btn' => 'New Proposal'],
    'LETTERHEAD' => ['title' => 'Official Letterhead', 'sub' => 'Draft official business letters with your PAN/VAT letterhead.', 'btn' => 'New Letter'],
    'MEMO' => ['title' => 'Memo & Notice', 'sub' => 'Publish internal memos and staff/customer notices.', 'btn' => 'New Memo / Notice'],
];
$meta = $docLabels[$docType] ?? $docLabels['LETTERHEAD'];
?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900"><?= e($meta['title']) ?></h1>
    <p class="text-sm text-slate-600"><?= e($meta['sub']) ?></p>
  </div>
  <button type="button" data-modal-open="addDocModal" class="btn btn-primary btn-sm">
    <i data-lucide="plus" class="w-4 h-4"></i> <?= e($meta['btn']) ?>
  </button>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Ref #</th><th>Date (BS)</th><th>Recipient</th><th>Subject</th><th>Signatory</th><th class="text-right">Action</th></tr></thead>
      <tbody>
        <?php if (empty($docs)): ?>
          <tr><td colspan="6" class="text-center text-slate-500 py-10">No documents saved yet.</td></tr>
        <?php else: foreach ($docs as $d): ?>
          <tr>
            <td class="font-mono text-xs font-semibold text-blue-700"><?= e($d['ref_number'] ?? '—') ?></td>
            <td class="text-xs text-slate-600 whitespace-nowrap"><?= e(bs_date($d['doc_date'])) ?></td>
            <td class="text-xs text-slate-700"><?= e($d['recipient'] ?? '—') ?></td>
            <td class="font-semibold text-slate-900"><?= e($d['subject']) ?></td>
            <td class="text-xs text-slate-600"><?= e($d['signatory_name'] ?? '—') ?></td>
            <td class="text-right">
              <a href="<?= url('/app/documents/' . $d['id'] . '/print') ?>" class="btn btn-secondary btn-sm">Print A4</a>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>

<div id="addDocModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900"><?= e($meta['btn']) ?></h2>
      <button type="button" data-modal-close class="text-slate-500 hover:text-slate-800 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/documents') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <input type="hidden" name="doc_type" value="<?= e($docType) ?>">
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Reference #</label><input type="text" name="ref_number" class="input font-mono" value="<?= e(substr($docType, 0, 4) . '-' . date('y') . '-' . rand(10, 99)) ?>"></div>
        <div><label class="label">Date *</label><input type="date" name="doc_date" value="<?= date('Y-m-d') ?>" required class="input"></div>
      </div>
      <div><label class="label">To / Recipient</label><input type="text" name="recipient" class="input" placeholder="e.g. To Whom It May Concern / Client Name"></div>
      <div><label class="label">Subject *</label><input type="text" name="subject" required class="input"></div>
      <div><label class="label">Body Content *</label><textarea name="body" rows="5" required class="input" placeholder="Write the full content here..."></textarea></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Signatory Name</label><input type="text" name="signatory_name" class="input" value="<?= e(\App\Core\Auth::user()['name'] ?? '') ?>"></div>
        <div><label class="label">Designation</label><input type="text" name="signatory_title" class="input" value="Managing Director"></div>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save &amp; Preview</button>
      </div>
    </form>
  </div>
</div>
