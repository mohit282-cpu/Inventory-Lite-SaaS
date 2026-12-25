<?php
$plans = [];
try {
    $plans = \App\Core\Database::fetchAll('SELECT * FROM saas_plans WHERE is_active = 1 ORDER BY price_monthly ASC');
} catch (\Throwable) {}
$img = fn(string $file) => asset('img/screenshots/' . $file) . '?v=4';
?>

<!-- 1. Editorial Hero Section -->
<section class="relative bg-white border-b border-zinc-200">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 pt-16 pb-20 md:pt-24 md:pb-24">
    <div class="max-w-3xl">
      <div class="inline-flex items-center gap-2 text-xs font-semibold text-zinc-700 border border-zinc-300 bg-white px-2.5 py-1 rounded mb-6">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-600"></span>
        Nepal Accounting &amp; POS &middot; Bikram Sambat &middot; VAT 13%
      </div>
      <h1 class="text-4xl sm:text-5xl md:text-[54px] font-bold tracking-[-0.03em] text-zinc-950 leading-[1.08] text-balance">
        Simple stock, billing, Udhaar &amp; accounting built for Nepal.
      </h1>
      <p class="mt-5 text-base sm:text-lg text-zinc-600 max-w-2xl leading-relaxed">
        Replace notebooks and spreadsheets with one fast system. Manage POS billing, customer credit ledgers, supplier bills, vouchers, payroll, VAT schedules, and branded A4 invoices with your own Logo, Stamp &amp; Signature.
      </p>
      <div class="mt-8 flex flex-wrap items-center gap-3">
        <a href="<?= url('/auth/signup') ?>" class="btn btn-primary px-5 py-2.5 text-[15px]">
          Start free workspace
          <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </a>
        <a href="<?= url('/demo') ?>" class="btn btn-secondary px-5 py-2.5 text-[15px]">
          Explore live demo
        </a>
      </div>
      <div class="mt-7 flex flex-wrap items-center gap-x-6 gap-y-2 text-xs font-medium text-zinc-600">
        <span>eSewa &middot; Khalti &middot; Fonepay</span>
        <span class="text-zinc-300">|</span>
        <span>A4 Tax Invoice &amp; 80mm Thermal</span>
        <span class="text-zinc-300">|</span>
        <span>English &amp; नेपाली</span>
        <span class="text-zinc-300">|</span>
        <span>Multi-Staff Roles</span>
      </div>
    </div>

    <!-- Real App Screenshot in Crisp Frame -->
    <div class="mt-12 rounded-lg border border-zinc-200 bg-white shadow-xl shadow-zinc-950/5 overflow-hidden">
      <div class="h-9 bg-zinc-50 border-b border-zinc-200 px-3.5 flex items-center justify-between">
        <div class="flex items-center gap-1.5">
          <span class="w-2.5 h-2.5 rounded-full bg-zinc-300"></span>
          <span class="w-2.5 h-2.5 rounded-full bg-zinc-300"></span>
          <span class="w-2.5 h-2.5 rounded-full bg-zinc-300"></span>
        </div>
        <span class="text-xs font-mono text-zinc-600">inventorylite.app/app/dashboard</span>
        <span class="text-xs font-medium text-emerald-700">Live workspace</span>
      </div>
      <img src="<?= e($img('hero-dashboard.png')) ?>" alt="Inventory Lite Dashboard showing real sales, charts, low stock alerts and Udhaar balances" class="w-full h-auto block">
    </div>
  </div>
</section>

<!-- 2. Key Numbers Strip -->
<section class="bg-zinc-50 border-b border-zinc-200">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 py-10 grid grid-cols-2 md:grid-cols-4 gap-6 text-left">
    <div>
      <div class="text-2xl md:text-3xl font-bold tracking-tight text-zinc-950 tabular-nums">16 Tabs</div>
      <div class="text-xs text-zinc-600 mt-1">Audit, VAT &amp; compliance reports</div>
    </div>
    <div>
      <div class="text-2xl md:text-3xl font-bold tracking-tight text-zinc-950 tabular-nums">13% VAT</div>
      <div class="text-xs text-zinc-600 mt-1">Schedules 7, 8, 9 &amp; 10 ready</div>
    </div>
    <div>
      <div class="text-2xl md:text-3xl font-bold tracking-tight text-zinc-950 tabular-nums">2083/84</div>
      <div class="text-xs text-zinc-600 mt-1">Nepal Shrawan–Ashadh fiscal year</div>
    </div>
    <div>
      <div class="text-2xl md:text-3xl font-bold tracking-tight text-zinc-950 tabular-nums">4 Roles</div>
      <div class="text-xs text-zinc-600 mt-1">Owner, Admin, Staff &amp; Auditor</div>
    </div>
  </div>
</section>

<!-- 3. Interactive Product Tour -->
<section id="tour" class="py-20 bg-white border-b border-zinc-200">
  <div class="max-w-7xl mx-auto px-4 sm:px-6">
    <div class="max-w-2xl mb-10">
      <div class="text-xs font-semibold uppercase tracking-wider text-zinc-500 mb-2">Product tour</div>
      <h2 class="text-3xl font-bold tracking-tight text-zinc-950 text-balance">Walk through every screen of the workspace.</h2>
    </div>

    <!-- Underline Tabs -->
    <div class="flex flex-wrap gap-1 border-b border-zinc-200 mb-8" id="tourTabs">
      <?php
        $tourItems = [
            ['dashboard', 'Dashboard', 'hero-dashboard.png', 'Daily pulse at a glance', 'See today\'s sales, monthly revenue, stock alerts, Udhaar receivables, payment channel shares, and top-selling items on one screen.'],
            ['pos', 'POS Terminal', 'pos.png', 'Built for busy counters', 'Search by name, SKU, or barcode. Apply discounts, toggle 13% VAT, accept Cash, eSewa, Khalti, Fonepay/Bank, or Udhaar with instant change math.'],
            ['udhaar', 'Udhaar Khata', 'udhaar.png', 'Every rupee accounted for', 'Every credit sale updates the customer ledger automatically. Record partial collections with FIFO bill settlement and printable statements.'],
            ['invoices', 'Tax Invoices', 'invoices.png', 'Branded A4 & thermal bills', 'Sequential fiscal-year invoice numbering (INV-83/84-0001) displaying your uploaded Logo, PAN/VAT number, Stamp, and Signature.'],
            ['products', 'Inventory', 'products.png', 'Stock & expiry control', 'Manage SKUs, barcodes, cost & selling prices, low-stock thresholds, and product expiry alerts with full movement history.'],
            ['reports', 'Proposal Writer', 'reports.png', 'Live editable office docs', 'Draft proposals, official letterheads, and memos inside a split-pane rich-text editor using your real shop branding.'],
        ];
        foreach ($tourItems as $idx => [$key, $label]):
      ?>
        <button type="button"
                data-tour="<?= e($key) ?>"
                class="tour-btn px-4 py-2.5 text-sm font-medium border-b-2 -mb-px transition-colors <?= $idx === 0 ? 'border-zinc-950 text-zinc-950' : 'border-transparent text-zinc-500 hover:text-zinc-800' ?>">
          <?= e($label) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <?php foreach ($tourItems as $idx => [$key, $label, $file, $heading, $desc]): ?>
      <div class="tour-panel <?= $idx === 0 ? '' : 'hidden' ?> grid lg:grid-cols-12 gap-8 items-start" data-panel="<?= e($key) ?>">
        <div class="lg:col-span-4 space-y-4 pt-2">
          <div class="text-xs font-mono text-zinc-500">0<?= $idx + 1 ?> / 06</div>
          <h3 class="text-2xl font-bold tracking-tight text-zinc-950"><?= e($heading) ?></h3>
          <p class="text-[15px] text-zinc-600 leading-relaxed"><?= e($desc) ?></p>
          <a href="<?= url('/demo') ?>" class="btn btn-secondary btn-sm">
            Open in demo <i data-lucide="arrow-up-right" class="w-3.5 h-3.5"></i>
          </a>
        </div>
        <div class="lg:col-span-8">
          <div class="rounded-lg border border-zinc-200 bg-zinc-50 overflow-hidden shadow-md shadow-zinc-950/5">
            <img src="<?= e($img($file)) ?>" alt="<?= e($heading) ?>" loading="lazy" decoding="async" class="w-full h-auto block">
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- 4. Structured Module Index (Clean hairline grid, no floating puffy boxes) -->
<section id="modules" class="py-20 bg-zinc-50 border-b border-zinc-200">
  <div class="max-w-7xl mx-auto px-4 sm:px-6">
    <div class="max-w-2xl mb-12">
      <div class="text-xs font-semibold uppercase tracking-wider text-zinc-500 mb-2">Modules</div>
      <h2 class="text-3xl font-bold tracking-tight text-zinc-950 text-balance">Everything included in one calm, connected system.</h2>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 border-t border-l border-zinc-200 bg-white">
      <?php
        $modules = [
            ['POS & Fast Billing', 'Barcode/SKU search, discounts, 13% VAT, eSewa, Khalti, Fonepay & Udhaar billing.'],
            ['Quotations & Estimates', 'Issue client quotes with validity dates and convert them into Tax Invoices in one click.'],
            ['Udhaar & Party Ledger', 'Unified Customer Receivables and Supplier Payables with partial FIFO settlement.'],
            ['Inventory & Expiry Alerts', 'Row-locked MySQL stock control, movement audit log, and near-expiry warnings.'],
            ['Vouchers & Cash/Bank', 'Payment, Receipt, Journal & Contra vouchers with TDS and real-time account balances.'],
            ['Recurring Transactions', 'Schedule monthly rent, internet & utilities with one-click Post Now.'],
            ['Payroll & Salaries', 'Staff directory, basic salary + allowance, TDS deductions & automatic expense posting.'],
            ['Proposal & Letterhead', 'Split-pane live editable rich-text editor with your Logo, Stamp & Signature.'],
            ['Audit & VAT Center', '16-tab registers, VAT Schedules (7–10), Sequence Gap Audit & CSV exports.'],
            ['Team & Access (RBAC)', 'Owner, Admin, Staff & Auditor logins with per-business tenant isolation.'],
            ['Fixed Assets Tracker', 'Record POS printers, scanners, furniture, serial numbers & asset cost.'],
            ['Memo & Notice Writer', 'Publish printable internal memos and notices with Ref # and BS/AD dates.'],
        ];
        foreach ($modules as [$title, $desc]):
      ?>
        <div class="p-6 border-r border-b border-zinc-200">
          <h3 class="font-semibold text-zinc-950 text-[15px] mb-1.5"><?= e($title) ?></h3>
          <p class="text-sm text-zinc-600 leading-relaxed"><?= e($desc) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 5. Pricing Section (Live from Super Admin Plans) -->
<section id="pricing" class="py-20 bg-white border-b border-zinc-200">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="max-w-2xl mb-12">
      <div class="text-xs font-semibold uppercase tracking-wider text-zinc-500 mb-2">Pricing</div>
      <h2 class="text-3xl font-bold tracking-tight text-zinc-950 text-balance">Straightforward monthly pricing in NPR.</h2>
      <p class="mt-2 text-zinc-600 text-sm">Start with the pre-loaded demo store. No setup fees.</p>
    </div>
    <div class="grid md:grid-cols-3 gap-5">
      <?php if (!empty($plans)): ?>
        <?php foreach ($plans as $idx => $pl): ?>
          <?php $pop = $pl['slug'] === 'business' || ($idx === 1 && count($plans) === 3); ?>
          <div class="card p-6 flex flex-col <?= $pop ? 'border-zinc-900 ring-1 ring-zinc-900' : '' ?>">
            <div class="flex items-center justify-between">
              <span class="text-sm font-semibold text-zinc-900"><?= e($pl['name']) ?></span>
              <?php if ($pop): ?><span class="badge badge-slate">Recommended</span><?php endif; ?>
            </div>
            <div class="mt-4 text-3xl font-bold tracking-tight text-zinc-950 tabular-nums">
              NPR <?= number_format((float) $pl['price_monthly'], 0) ?><span class="text-sm font-normal text-zinc-500"> / mo</span>
            </div>
            <div class="text-xs text-zinc-500 mt-1 tabular-nums">NPR <?= number_format((float) $pl['price_yearly'], 0) ?> billed yearly</div>
            <p class="mt-3 text-sm text-zinc-600"><?= e($pl['description'] ?? '') ?></p>
            <ul class="mt-5 pt-5 border-t border-zinc-100 space-y-2 text-sm text-zinc-700 flex-1">
              <li>Up to <strong><?= (int) $pl['max_users'] ?></strong> team members</li>
              <li>Up to <strong><?= number_format((int) $pl['max_products']) ?></strong> products</li>
              <li>Up to <strong><?= (int) $pl['max_businesses'] ?></strong> business workspace(s)</li>
              <li>POS, Udhaar, Vouchers &amp; VAT 13%</li>
              <li>Logo, Stamp &amp; Signature on PDFs</li>
            </ul>
            <a href="<?= url('/auth/signup') ?>" class="btn <?= $pop ? 'btn-primary' : 'btn-secondary' ?> mt-6 w-full">Get started</a>
          </div>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- 6. FAQ (Clean hairline accordion) -->
<section id="faq" class="py-20 bg-zinc-50 border-b border-zinc-200">
  <div class="max-w-3xl mx-auto px-4 sm:px-6">
    <h2 class="text-2xl font-bold tracking-tight text-zinc-950 mb-8">Common questions</h2>
    <div class="divide-y divide-zinc-200 border-y border-zinc-200">
      <?php
        $faqs = [
            ['Does it support Bikram Sambat (B.S.) dates and Nepal Fiscal Year?', 'Yes. Every bill, report, voucher, and letterhead uses Nepal\'s Shrawan–Ashadh fiscal year (e.g. 2083/84) with dual BS + AD date display.'],
            ['Can I track 13% VAT and PAN bills?', 'Yes. Choose None, PAN Registered, or VAT Registered in Settings. You get sequential invoice numbering and filing-ready VAT Schedules 7, 8, 9 & 10.'],
            ['Can I print on an 80mm thermal printer or A4 paper?', 'Yes. Every invoice has a one-click toggle between A4 Tax Invoice (with Logo, Stamp & Signature) and 80mm Thermal Receipt format.'],
            ['Does it work with eSewa, Khalti, Fonepay & Udhaar?', 'Yes. Record Cash, eSewa, Khalti, Bank Transfer/Fonepay, Card, Partial Udhaar, or Full Udhaar at the POS counter.'],
            ['Can I give separate logins to my staff and accountant?', 'Yes. Use Team & Access to add staff with Owner, Admin, Staff (cashier), or read-only Auditor roles.'],
        ];
        foreach ($faqs as [$q, $a]):
      ?>
        <details class="py-5 group">
          <summary class="font-medium text-zinc-950 cursor-pointer list-none flex items-center justify-between gap-4 text-[15px]">
            <span><?= e($q) ?></span>
            <i data-lucide="plus" class="w-4 h-4 text-zinc-500 shrink-0 group-open:rotate-45 transition-transform"></i>
          </summary>
          <p class="mt-3 text-sm text-zinc-600 leading-relaxed max-w-2xl"><?= e($a) ?></p>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 7. Calm, Authoritative Closing CTA -->
<section class="py-20 bg-zinc-950 text-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col md:flex-row md:items-center justify-between gap-6">
    <div>
      <h2 class="text-2xl md:text-3xl font-bold tracking-tight">Ready to move off spreadsheets?</h2>
      <p class="mt-2 text-zinc-400 text-sm sm:text-base">Open the pre-loaded Himalayan Mart demo store in one click or create your workspace.</p>
    </div>
    <div class="flex flex-wrap gap-3 shrink-0">
      <a href="<?= url('/auth/signup') ?>" class="btn bg-white text-zinc-950 hover:bg-zinc-200 px-5 py-2.5">Create free account</a>
      <a href="<?= url('/demo') ?>" class="btn border border-zinc-700 text-white hover:bg-zinc-900 px-5 py-2.5">Try live demo</a>
    </div>
  </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const btns = document.querySelectorAll('.tour-btn');
  const panels = document.querySelectorAll('.tour-panel');
  btns.forEach((btn) => {
    btn.addEventListener('click', () => {
      const target = btn.dataset.tour;
      btns.forEach((b) => {
        const active = b.dataset.tour === target;
        b.className = 'tour-btn px-4 py-2.5 text-sm font-medium border-b-2 -mb-px transition-colors ' +
          (active ? 'border-zinc-950 text-zinc-950' : 'border-transparent text-zinc-500 hover:text-zinc-800');
      });
      panels.forEach((p) => {
        p.classList.toggle('hidden', p.dataset.panel !== target);
      });
    });
  });
});
</script>
