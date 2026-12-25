<?php
$biz = \App\Core\Auth::business();
$docLabels = [
    'PROPOSAL' => ['title' => 'Proposal Writer', 'sub' => 'Write Professional Proposals', 'btn' => 'New Proposal', 'all' => 'All Proposals'],
    'LETTERHEAD' => ['title' => 'Official Letterhead', 'sub' => 'Write Official Business Letters', 'btn' => 'New Letter', 'all' => 'All Letters'],
    'MEMO' => ['title' => 'Memo & Notice', 'sub' => 'Publish Internal Memos & Notices', 'btn' => 'New Memo', 'all' => 'All Memos'],
];
$meta = $docLabels[$docType] ?? $docLabels['PROPOSAL'];
$mode = ($_GET['tab'] ?? 'write') === 'list' ? 'list' : 'write';
$todayBs = \App\Core\BsDate::format(null, 'medium');
$bizName = e($biz['name'] ?? 'Our Business');

$defaultBody = match ($docType) {
    'PROPOSAL' => "<h1>Business Proposal</h1>
<p><strong>Date:</strong> {$todayBs} BS &nbsp;&nbsp; <strong>Prepared by:</strong> {$bizName}</p>
<h2>1. Executive Summary</h2>
<p>This proposal outlines our commitment to delivering high-quality products and services. We understand your needs and are confident in our ability to provide exceptional value.</p>
<h2>2. About Us</h2>
<p>{$bizName} is a professional business committed to providing reliable quality with years of experience and a dedicated team.</p>
<h2>3. Scope &amp; Objectives</h2>
<ul>
  <li>Objective 1 — Primary deliverable and supply schedule</li>
  <li>Objective 2 — Quality assurance and competitive pricing</li>
  <li>Objective 3 — After-sales support and account management</li>
</ul>
<h2>4. Payment Terms</h2>
<p>Payment can be made via Bank Transfer, eSewa, Khalti, or Cash within 15 days of invoice date.</p>",
    'MEMO' => "<h1>Internal Memo &amp; Notice</h1>
<p>All concerned staff and departments are hereby informed regarding the upcoming operational schedule and compliance guidelines.</p>
<ul>
  <li>Ensure all daily sales and Udhaar entries are recorded accurately in the POS system.</li>
  <li>Complete physical stock verification before month-end closing.</li>
</ul>
<p>Your cooperation is greatly appreciated.</p>",
    default => "<p>Dear Sir / Madam,</p>
<p>This is to formally confirm that <strong>{$bizName}</strong> maintains active business operations and tax compliance in Nepal.</p>
<p>Please feel free to contact us should you require any additional information or supporting documentation.</p>
<p>Sincerely,</p>",
};
$totalDocs = count($docs);
?>

<!-- Header -->
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900 tracking-tight"><?= e($meta['title']) ?></h1>
    <div class="flex flex-wrap items-center gap-2 mt-1">
      <span class="text-sm text-slate-600"><?= e($meta['sub']) ?></span>
      <span class="badge badge-blue"><i data-lucide="calendar" class="w-3 h-3 mr-1"></i> <?= e($todayBs) ?> BS</span>
    </div>
  </div>
  <a href="<?= url('/app/' . match($docType) { 'PROPOSAL' => 'proposals', 'MEMO' => 'memos', default => 'letterhead' }) ?>" class="btn btn-primary btn-sm">
    <i data-lucide="plus" class="w-4 h-4"></i> <?= e($meta['btn']) ?>
  </a>
</div>

<!-- 3 Top-Bordered Summary KPIs (matches reference) -->
<div class="grid sm:grid-cols-3 gap-4 mb-5">
  <div class="card p-4 border-t-4 border-t-zinc-900">
    <div class="text-xs font-semibold uppercase tracking-wider text-slate-600">Total <?= e($meta['title'] === 'Proposal Writer' ? 'Proposals' : 'Documents') ?></div>
    <div class="mt-1.5 text-2xl font-extrabold text-blue-700"><?= $totalDocs ?></div>
  </div>
  <div class="card p-4 border-t-4 border-t-amber-500">
    <div class="text-xs font-semibold uppercase tracking-wider text-slate-600">Recent (This Month)</div>
    <div class="mt-1.5 text-2xl font-extrabold text-amber-700"><?= count(array_filter($docs, fn($d) => str_starts_with($d['doc_date'], date('Y-m')))) ?></div>
  </div>
  <div class="card p-4 border-t-4 border-t-emerald-500">
    <div class="text-xs font-semibold uppercase tracking-wider text-slate-600">Branding Ready</div>
    <div class="mt-1.5 text-sm font-bold text-emerald-700 flex items-center gap-1.5">
      <i data-lucide="check-circle-2" class="w-4 h-4"></i>
      <?= (!empty($biz['logo_url']) || !empty($biz['signature_url']) || !empty($biz['stamp_url'])) ? 'Logo / Stamp / Sign Active' : 'Upload in Settings' ?>
    </div>
  </div>
</div>

<!-- Mode Tabs -->
<div class="inline-flex gap-1.5 bg-white border border-slate-200 rounded-lg p-1 mb-5">
  <a href="?tab=write" class="px-4 py-1.5 rounded-lg text-sm font-semibold <?= $mode === 'write' ? 'bg-zinc-100 text-zinc-900' : 'text-slate-600 hover:bg-slate-100' ?>">
    Write <?= e(ucfirst(strtolower($docType))) ?>
  </a>
  <a href="?tab=list" class="px-4 py-1.5 rounded-lg text-sm font-semibold <?= $mode === 'list' ? 'bg-zinc-100 text-zinc-900' : 'text-slate-600 hover:bg-slate-100' ?>">
    <?= e($meta['all']) ?> (<?= $totalDocs ?>)
  </a>
</div>

<?php if ($mode === 'list'): ?>
  <div class="card overflow-hidden">
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Ref #</th><th>Date (BS)</th><th>Recipient</th><th>Subject</th><th>Signatory</th><th class="text-right">Action</th></tr></thead>
        <tbody>
          <?php if (empty($docs)): ?>
            <tr><td colspan="6" class="text-center text-slate-500 py-10">No saved documents yet.</td></tr>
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
<?php else: ?>
  <!-- Split-Pane Live Editable Designer -->
  <form method="POST" action="<?= url('/app/documents') ?>" id="docEditorForm" class="grid lg:grid-cols-12 gap-5 items-start">
    <?= \App\Core\Csrf::field() ?>
    <input type="hidden" name="doc_type" value="<?= e($docType) ?>">
    <input type="hidden" name="body" id="hiddenBodyInput">

    <!-- Left Sidebar Details Form -->
    <div class="lg:col-span-4 card p-5 space-y-3.5 sticky top-[72px]">
      <div class="font-bold text-slate-900 flex items-center gap-2 pb-2 border-b">
        <i data-lucide="file-pen-line" class="w-4 h-4 text-blue-600"></i>
        <?= e($meta['btn']) ?>
      </div>

      <div class="p-3 rounded-lg bg-amber-50 border border-amber-200/80">
        <div class="text-xs font-semibold uppercase text-amber-800">Date (BS)</div>
        <div class="text-sm font-bold text-amber-900 mt-0.5"><?= e($todayBs) ?> BS</div>
      </div>

      <div>
        <label class="label">Title / Subject *</label>
        <input type="text" name="subject" id="inputSubject" required class="input" placeholder="e.g. Bulk Grocery Supply Proposal" value="<?= e($docType === 'PROPOSAL' ? 'Business Proposal' : ($docType === 'MEMO' ? 'Internal Notice' : 'Official Reference Letter')) ?>">
      </div>

      <div class="grid grid-cols-2 gap-2.5">
        <div>
          <label class="label">Reference #</label>
          <input type="text" name="ref_number" id="inputRef" class="input font-mono text-xs" value="<?= e(substr($docType, 0, 4) . '-83/84-' . sprintf('%02d', $totalDocs + 1)) ?>">
        </div>
        <div>
          <label class="label">Date (AD)</label>
          <input type="date" name="doc_date" id="inputDate" value="<?= date('Y-m-d') ?>" required class="input text-xs">
        </div>
      </div>

      <div class="pt-2 border-t">
        <div class="text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Client / Recipient</div>
        <input type="text" name="recipient" id="inputRecipient" class="input" placeholder="Client / Company name">
      </div>

      <div class="grid grid-cols-2 gap-2.5 pt-2 border-t">
        <div>
          <label class="label">Signatory Name</label>
          <input type="text" name="signatory_name" id="inputSigName" class="input text-xs" value="<?= e(\App\Core\Auth::user()['name'] ?? '') ?>">
        </div>
        <div>
          <label class="label">Designation</label>
          <input type="text" name="signatory_title" id="inputSigTitle" class="input text-xs" value="Managing Director">
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-full py-2.5 mt-2">
        <i data-lucide="save" class="w-4 h-4"></i> Save &amp; Open Print View
      </button>
    </div>

    <!-- Right Live Editable Rich-Text A4 Preview -->
    <div class="lg:col-span-8 card overflow-hidden">
      <div class="px-4 py-2.5 bg-slate-50 border-b flex flex-wrap items-center justify-between gap-2">
        <span class="font-bold text-sm text-slate-900">Live Editable Preview</span>
        <span class="text-xs text-slate-600">Click anywhere inside the document to edit directly</span>
      </div>

      <!-- Rich Formatting Toolbar -->
      <div class="px-3 py-2 bg-white border-b flex flex-wrap items-center gap-1.5 text-xs">
        <select id="fmtBlock" class="input py-1 px-2 text-xs w-28">
          <option value="p">Paragraph</option>
          <option value="h1">Heading 1</option>
          <option value="h2">Heading 2</option>
          <option value="h3">Heading 3</option>
        </select>
        <button type="button" class="tb-btn px-2 py-1 rounded border border-slate-200 hover:bg-slate-100 font-bold" data-cmd="bold" title="Bold">B</button>
        <button type="button" class="tb-btn px-2 py-1 rounded border border-slate-200 hover:bg-slate-100 italic" data-cmd="italic" title="Italic">I</button>
        <button type="button" class="tb-btn px-2 py-1 rounded border border-slate-200 hover:bg-slate-100 underline" data-cmd="underline" title="Underline">U</button>
        <button type="button" class="tb-btn px-2 py-1 rounded border border-slate-200 hover:bg-slate-100 line-through" data-cmd="strikeThrough" title="Strike">S</button>
        <span class="w-px h-5 bg-slate-200 mx-0.5"></span>
        <button type="button" class="tb-btn px-2 py-1 rounded border border-slate-200 hover:bg-slate-100" data-cmd="justifyLeft" title="Align Left">&#8676;</button>
        <button type="button" class="tb-btn px-2 py-1 rounded border border-slate-200 hover:bg-slate-100" data-cmd="justifyCenter" title="Align Center">&#8596;</button>
        <button type="button" class="tb-btn px-2 py-1 rounded border border-slate-200 hover:bg-slate-100" data-cmd="justifyRight" title="Align Right">&#8677;</button>
        <span class="w-px h-5 bg-slate-200 mx-0.5"></span>
        <button type="button" class="tb-btn px-2 py-1 rounded border border-slate-200 hover:bg-slate-100" data-cmd="insertUnorderedList">&bull; List</button>
        <button type="button" class="tb-btn px-2 py-1 rounded border border-slate-200 hover:bg-slate-100" data-cmd="insertOrderedList">1. List</button>
        <button type="button" class="tb-btn px-2 py-1 rounded border border-slate-200 hover:bg-slate-100" data-cmd="formatBlock" data-val="blockquote">&ldquo; Quote</button>
        <button type="button" class="tb-btn px-2 py-1 rounded border border-slate-200 hover:bg-slate-100" data-cmd="insertHorizontalRule">&mdash; Line</button>
        <button type="button" id="insertTableBtn" class="px-2 py-1 rounded border border-slate-200 hover:bg-slate-100">&#9638; Table</button>
        <span class="w-px h-5 bg-slate-200 mx-0.5"></span>
        <button type="button" class="tb-btn px-2 py-1 rounded border border-slate-200 hover:bg-slate-100" data-cmd="undo">&#8630; Undo</button>
        <button type="button" class="tb-btn px-2 py-1 rounded border border-slate-200 hover:bg-slate-100" data-cmd="redo">&#8631; Redo</button>
      </div>

      <!-- Editable A4 Sheet Preview -->
      <div class="p-6 md:p-8 bg-slate-100 overflow-x-auto">
        <div class="bg-white shadow-sm border border-slate-200 rounded-lg max-w-3xl mx-auto p-8">
          <!-- Live Letterhead Header -->
          <div class="flex items-start justify-between gap-4 border-b-2 border-zinc-900 pb-4 mb-5">
            <div class="flex items-start gap-3.5">
              <?php if (!empty($biz['logo_url'])): ?>
                <img src="<?= url('/' . ltrim($biz['logo_url'], '/')) ?>" alt="Logo" class="h-14 w-auto max-w-[130px] object-contain shrink-0">
              <?php endif; ?>
              <div>
                <div class="text-xl font-extrabold text-slate-900"><?= e($biz['name'] ?? '') ?></div>
                <?php if (!empty($biz['address'])): ?><div class="text-xs text-slate-600"><?= e($biz['address']) ?></div><?php endif; ?>
                <div class="text-xs text-slate-600"><?= e($biz['phone'] ?? '') ?> <?= !empty($biz['email']) ? '· ' . e($biz['email']) : '' ?></div>
              </div>
            </div>
            <div class="text-right text-xs text-slate-600">
              <?php if (!empty($biz['pan_number']) || !empty($biz['vat_number'])): ?>
                <div class="font-bold text-slate-900"><?= e($biz['tax_registration_type']) ?>: <?= e($biz['vat_number'] ?: $biz['pan_number']) ?></div>
              <?php endif; ?>
              <div class="mt-1 font-semibold uppercase text-blue-700"><?= e($docType) ?></div>
            </div>
          </div>

          <div class="flex justify-between text-xs text-slate-600 mb-3">
            <div><strong>Ref:</strong> <span id="prevRef" class="font-mono"></span></div>
            <div><strong>Date:</strong> <?= e($todayBs) ?> BS</div>
          </div>
          <div class="text-sm mb-2"><strong>To:</strong> <span id="prevRecipient" class="text-slate-700">Client / Recipient</span></div>
          <div class="text-sm font-bold underline underline-offset-4 mb-4">Subject: <span id="prevSubject"></span></div>

          <!-- Contenteditable Rich Body -->
          <div id="richEditor" contenteditable="true" class="prose prose-sm max-w-none min-h-[300px] p-3 -mx-3 rounded-lg border border-transparent hover:border-blue-200 focus:border-blue-400 focus:bg-blue-50/10 outline-none text-slate-800 leading-relaxed">
            <?= $defaultBody ?>
          </div>

          <!-- Live Signature & Stamp Footer -->
          <div class="mt-8 pt-4 flex items-end gap-10">
            <div>
              <?php if (!empty($biz['signature_url'])): ?>
                <img src="<?= url('/' . ltrim($biz['signature_url'], '/')) ?>" alt="Signature" class="h-24 w-auto max-w-[240px] object-contain mb-1.5">
              <?php endif; ?>
              <div class="border-t border-slate-400 w-56 pt-2 text-sm">
                <div class="font-bold" id="prevSigName"></div>
                <div class="text-xs text-slate-600" id="prevSigTitle"></div>
                <div class="text-xs text-slate-600"><?= e($biz['name'] ?? '') ?></div>
              </div>
            </div>
            <?php if (!empty($biz['stamp_url'])): ?>
              <img src="<?= url('/' . ltrim($biz['stamp_url'], '/')) ?>" alt="Company Stamp" class="h-28 w-auto max-w-[180px] object-contain">
            <?php endif; ?>
          </div>
        </div>
      </div>
    </div>
  </form>

  <style>
    #richEditor h1 { font-size: 1.5rem; font-weight: 800; margin: 0 0 0.75rem; color: #0f172a; }
    #richEditor h2 { font-size: 1.125rem; font-weight: 700; margin: 1.1rem 0 0.45rem; color: #0f172a; }
    #richEditor h3 { font-size: 1rem; font-weight: 600; margin: 0.9rem 0 0.35rem; color: #1e293b; }
    #richEditor p { margin: 0.45rem 0; }
    #richEditor ul { list-style: disc; padding-left: 1.5rem; margin: 0.45rem 0; }
    #richEditor ol { list-style: decimal; padding-left: 1.5rem; margin: 0.45rem 0; }
    #richEditor blockquote { border-left: 3px solid #2563eb; padding-left: 0.9rem; color: #475569; margin: 0.6rem 0; }
    #richEditor table { width: 100%; border-collapse: collapse; margin: 0.75rem 0; }
    #richEditor td, #richEditor th { border: 1px solid #cbd5e1; padding: 0.4rem 0.6rem; text-align: left; }
    #richEditor hr { border-top: 1px solid #cbd5e1; margin: 1rem 0; }
  </style>

  <script>
  (() => {
    const editor = document.getElementById('richEditor');
    const syncText = (inputId, prevId, fallback) => {
      const inp = document.getElementById(inputId);
      const prev = document.getElementById(prevId);
      if (!inp || !prev) return;
      const update = () => { prev.textContent = inp.value.trim() || fallback; };
      inp.addEventListener('input', update);
      update();
    };
    syncText('inputRef', 'prevRef', '—');
    syncText('inputRecipient', 'prevRecipient', 'Client / Recipient');
    syncText('inputSubject', 'prevSubject', 'Untitled Document');
    syncText('inputSigName', 'prevSigName', 'Authorized Signatory');
    syncText('inputSigTitle', 'prevSigTitle', '');

    document.querySelectorAll('.tb-btn').forEach((btn) => {
      btn.addEventListener('click', () => {
        editor.focus();
        document.execCommand(btn.dataset.cmd, false, btn.dataset.val || null);
      });
    });

    document.getElementById('fmtBlock')?.addEventListener('change', (e) => {
      editor.focus();
      document.execCommand('formatBlock', false, e.target.value);
    });

    document.getElementById('insertTableBtn')?.addEventListener('click', () => {
      editor.focus();
      document.execCommand('insertHTML', false, '<table><thead><tr><th>Item</th><th>Qty</th><th>Rate</th><th>Amount</th></tr></thead><tbody><tr><td>Description</td><td>1</td><td>0.00</td><td>0.00</td></tr></tbody></table><p></p>');
    });

    document.getElementById('docEditorForm')?.addEventListener('submit', () => {
      document.getElementById('hiddenBodyInput').value = editor.innerHTML;
    });
  })();
  </script>
<?php endif; ?>
