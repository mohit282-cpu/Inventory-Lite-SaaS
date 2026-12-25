<?php
$plans = [];
try {
    $plans = \App\Core\Database::fetchAll('SELECT * FROM saas_plans WHERE is_active = 1 ORDER BY price_monthly ASC');
} catch (\Throwable) {}
$img = fn(string $file) => asset('img/screenshots/' . $file) . '?v=3';
?>

<!-- 1. Hero Section with Live Dashboard Screenshot -->
<section class="relative overflow-hidden bg-gradient-to-b from-blue-50/80 via-slate-50/40 to-white pt-14 pb-20 md:pt-20 md:pb-24">
  <div class="max-w-7xl mx-auto px-4 sm:px-6">
    <div class="text-center max-w-4xl mx-auto">
      <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-blue-100 text-blue-800 text-xs font-semibold mb-6">
        <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
        Built for Nepal &middot; Bikram Sambat (B.S.) &middot; VAT 13% &middot; eSewa &amp; Khalti Ready
      </span>
      <h1 class="text-4xl sm:text-5xl md:text-6xl font-extrabold tracking-tight text-slate-900 leading-[1.08]">
        All-in-One Stock, Billing, <span class="text-blue-600">Udhaar</span> &amp; Accounting for Nepal
      </h1>
      <p class="mt-5 text-base sm:text-lg md:text-xl text-slate-600 max-w-2xl mx-auto leading-relaxed">
        Run your entire shop from one simple dashboard — POS billing, Udhaar khata, vouchers, payroll, VAT schedules, editable proposals, and branded A4 invoices with your own Logo, Stamp &amp; Signature.
      </p>
      <div class="mt-8 flex flex-wrap items-center justify-center gap-3.5">
        <a href="<?= url('/auth/signup') ?>" class="btn btn-primary px-6 py-3 text-base shadow-sm">
          Start Free Workspace
          <i data-lucide="arrow-right" class="w-4 h-4"></i>
        </a>
        <a href="<?= url('/demo') ?>" class="btn btn-secondary px-6 py-3 text-base">
          <i data-lucide="play-circle" class="w-4 h-4 text-blue-600"></i>
          Try Live Demo
        </a>
      </div>
      <div class="mt-6 flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-xs font-medium text-slate-600">
        <span class="inline-flex items-center gap-1.5"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i> Multi-Tenant SaaS</span>
        <span class="inline-flex items-center gap-1.5"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i> 80mm Thermal &amp; A4 PDF</span>
        <span class="inline-flex items-center gap-1.5"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i> English &amp; नेपाली UI</span>
        <span class="inline-flex items-center gap-1.5"><i data-lucide="check-circle-2" class="w-4 h-4 text-emerald-600"></i> Team Roles &amp; Permissions</span>
      </div>
    </div>

    <!-- Hero Browser Frame Screenshot -->
    <div class="mt-12 max-w-6xl mx-auto">
      <div class="rounded-2xl border border-slate-200 bg-white shadow-2xl shadow-slate-900/10 overflow-hidden">
        <div class="h-10 bg-slate-100 border-b border-slate-200 px-4 flex items-center gap-2">
          <span class="w-3 h-3 rounded-full bg-rose-400"></span>
          <span class="w-3 h-3 rounded-full bg-amber-400"></span>
          <span class="w-3 h-3 rounded-full bg-emerald-400"></span>
          <span class="ml-3 text-xs font-mono text-slate-600 truncate">inventorylite.app/app/dashboard — Himalayan Mart Pvt. Ltd.</span>
        </div>
        <img src="<?= e($img('hero-dashboard.png')) ?>" alt="Inventory Lite Dashboard showing live sales, Udhaar, low stock alerts and charts" class="w-full h-auto block">
      </div>
    </div>
  </div>
</section>

<!-- 2. Interactive Software Screenshot Tour -->
<section id="tour" class="py-20 bg-white border-t border-slate-200/70">
  <div class="max-w-7xl mx-auto px-4 sm:px-6">
    <div class="text-center max-w-2xl mx-auto mb-10">
      <span class="badge badge-blue mb-3">Inside the Software</span>
      <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight">See Every Screen Before You Sign Up</h2>
      <p class="mt-3 text-slate-600">Click any tab below to preview real screens from the live Inventory Lite workspace.</p>
    </div>

    <!-- Tour Tabs -->
    <div class="flex flex-wrap justify-center gap-2 mb-8" id="tourTabs">
      <?php
        $tourItems = [
            ['dashboard', 'Dashboard', 'hero-dashboard.png', 'Real-Time Business Overview', 'Track today\'s sales, monthly revenue, stock alerts, Udhaar receivables, payment channel shares, and top-selling items from one screen.'],
            ['pos', 'POS Terminal', 'pos.png', 'Fast Counter Billing', 'Search by name, SKU, or barcode. Apply fixed or percentage discounts, toggle 13% VAT, accept Cash, eSewa, Khalti, Fonepay/Bank, or Udhaar with automatic change calculation.'],
            ['udhaar', 'Udhaar Khata', 'udhaar.png', 'Smart Credit & Receivable Tracking', 'Never lose track of customer credit again. Every Udhaar sale updates the customer ledger automatically with partial payment recording and FIFO bill settlement.'],
            ['invoices', 'Tax Invoices', 'invoices.png', 'A4 Tax Invoices & 80mm Thermal Receipts', 'Sequential fiscal-year invoice numbering (e.g. INV-83/84-0001) displaying your uploaded Business Logo, PAN/VAT number, Stamp, and Authorized Signature.'],
            ['products', 'Inventory', 'products.png', 'Products, Categories & Expiry Alerts', 'Manage SKUs, barcodes, cost & selling prices, stock thresholds, and product expiry dates with near-expiry & expired warnings.'],
            ['reports', 'Reports & VAT', 'business-reports.png', '16-Tab Audit, VAT Schedules & P&L', 'Complete Profit & Loss, Balance Sheet, Trial Balance, Nepal VAT Schedules (7–10), Sequence Gap Audit, and one-click CSV exports.'],
        ];
        foreach ($tourItems as $idx => [$key, $label]):
      ?>
        <button type="button"
                data-tour="<?= e($key) ?>"
                class="tour-btn px-4 py-2 rounded-lg text-sm font-semibold border transition-all <?= $idx === 0 ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50' ?>">
          <?= e($label) ?>
        </button>
      <?php endforeach; ?>
    </div>

    <!-- Tour Panels -->
    <?php foreach ($tourItems as $idx => [$key, $label, $file, $heading, $desc]): ?>
      <div class="tour-panel <?= $idx === 0 ? '' : 'hidden' ?> grid lg:grid-cols-12 gap-8 items-center" data-panel="<?= e($key) ?>">
        <div class="lg:col-span-4 space-y-4">
          <span class="badge badge-blue"><?= e($label) ?></span>
          <h3 class="text-2xl font-bold text-slate-900"><?= e($heading) ?></h3>
          <p class="text-slate-600 leading-relaxed"><?= e($desc) ?></p>
          <a href="<?= url('/demo') ?>" class="btn btn-primary btn-sm">
            Try <?= e($label) ?> in Live Demo <i data-lucide="arrow-right" class="w-3.5 h-3.5"></i>
          </a>
        </div>
        <div class="lg:col-span-8">
          <div class="rounded-xl border border-slate-200 bg-slate-50 shadow-lg overflow-hidden">
            <img src="<?= e($img($file)) ?>" alt="<?= e($heading) ?>" class="w-full h-auto block">
          </div>
        </div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<!-- 3. Complete Feature & Module Grid -->
<section id="modules" class="py-20 bg-slate-50 border-t border-slate-200/70">
  <div class="max-w-7xl mx-auto px-4 sm:px-6">
    <div class="text-center max-w-2xl mx-auto mb-14">
      <span class="badge badge-blue mb-3">Complete Suite</span>
      <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight text-balance">Everything Your Business Needs in One Place</h2>
      <p class="mt-3 text-slate-600">From daily counter sales to full Nepali accounting, payroll, and official office documents.</p>
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5">
      <?php
        $modules = [
            ['shopping-cart', 'POS & Fast Billing', 'Barcode/SKU search, discounts, 13% VAT, eSewa, Khalti, Fonepay & Udhaar billing.'],
            ['file-spreadsheet', 'Quotations & Estimates', 'Create client quotes with validity dates and convert them into real Tax Invoices in one click.'],
            ['wallet', 'Udhaar & Party Ledger', 'Unified Customer Receivables & Supplier Payables with partial FIFO payment collection.'],
            ['boxes', 'Stock & Expiry Alerts', 'Real-time row-locked MySQL stock control, low-stock alerts, and product expiry monitoring.'],
            ['book-open', 'Vouchers & Cash/Bank', 'Payment, Receipt, Journal & Contra vouchers with automatic TDS and account balances.'],
            ['repeat', 'Recurring Transactions', 'Auto-schedule monthly rent, internet, utilities & regular income with one-click Post Now.'],
            ['users-round', 'Payroll & Staff Salaries', 'Employee directory, basic salary + allowance, TDS deductions & automatic expense posting.'],
            ['file-signature', 'Proposal & Letterhead', 'Live editable split-pane rich-text editor with your Logo, Stamp & Signature on A4 PDFs.'],
            ['scroll-text', 'Memo & Notice Writer', 'Publish internal memos and staff notices with reference numbers and BS/AD dates.'],
            ['shield-check', '16-Tab Audit & VAT Center', 'Sales/Purchase registers, Nepal VAT Schedules (7–10), Sequence Gap Audit & CSV exports.'],
            ['users', 'Team & Access (RBAC)', 'Add staff accounts with Owner, Admin, Staff, or Auditor permissions and full audit logs.'],
            ['image', 'Custom Brand Identity', 'Upload your business Logo, Company Stamp & Authorized Signature once — applied everywhere.'],
        ];
        foreach ($modules as [$icon, $title, $desc]):
      ?>
        <div class="card p-5 hover:border-blue-300 hover:shadow-md transition-all">
          <h3 class="font-bold text-slate-900 mb-2 flex items-center gap-2.5">
            <i data-lucide="<?= e($icon) ?>" class="w-5 h-5 text-blue-600 shrink-0"></i>
            <span><?= e($title) ?></span>
          </h3>
          <p class="text-sm text-slate-600 leading-relaxed"><?= e($desc) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 4. Screenshot Gallery Strip -->
<section class="py-16 bg-white border-t border-slate-200/70">
  <div class="max-w-7xl mx-auto px-4 sm:px-6">
    <div class="text-center max-w-2xl mx-auto mb-10">
      <h2 class="text-2xl md:text-3xl font-bold text-slate-900">Built for Clarity &amp; Speed on Every Device</h2>
      <p class="mt-2 text-slate-600 text-sm">Clean tables, instant search, printable receipts, and zero clutter.</p>
    </div>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
      <?php
        $gallery = [
            ['stock.png', 'Stock Movement Log'],
            ['invoices.png', 'Tax Invoices'],
            ['reports.png', 'Editable Proposal Writer'],
            ['products.png', 'Product Catalog'],
        ];
        foreach ($gallery as [$file, $caption]):
      ?>
        <figure class="card overflow-hidden group">
          <img src="<?= e($img($file)) ?>" alt="<?= e($caption) ?>" class="w-full h-44 object-cover object-top group-hover:scale-[1.02] transition-transform">
          <figcaption class="px-3.5 py-2.5 text-xs font-semibold text-slate-700 border-t border-slate-100"><?= e($caption) ?></figcaption>
        </figure>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 5. How It Works (3 Steps) -->
<section class="py-20 bg-slate-50 border-t border-slate-200/70">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="text-center max-w-2xl mx-auto mb-12">
      <h2 class="text-3xl font-extrabold text-slate-900">Start Running Smarter in 3 Simple Steps</h2>
    </div>
    <div class="grid md:grid-cols-3 gap-6">
      <div class="card p-6 text-center">
        <div class="w-11 h-11 rounded-full bg-blue-600 text-white font-extrabold text-lg flex items-center justify-center mx-auto mb-4">1</div>
        <h3 class="font-bold text-slate-900 text-lg">Create Your Account</h3>
        <p class="mt-2 text-sm text-slate-600">Sign up in 30 seconds and configure your shop name, PAN/VAT number, and Nepal BS calendar preference.</p>
      </div>
      <div class="card p-6 text-center">
        <div class="w-11 h-11 rounded-full bg-blue-600 text-white font-extrabold text-lg flex items-center justify-center mx-auto mb-4">2</div>
        <h3 class="font-bold text-slate-900 text-lg">Add Products &amp; Branding</h3>
        <p class="mt-2 text-sm text-slate-600">Upload your Logo, Stamp &amp; Signature, add categories/products with prices, and invite your cashier or accountant.</p>
      </div>
      <div class="card p-6 text-center">
        <div class="w-11 h-11 rounded-full bg-blue-600 text-white font-extrabold text-lg flex items-center justify-center mx-auto mb-4">3</div>
        <h3 class="font-bold text-slate-900 text-lg">Bill, Track &amp; Grow</h3>
        <p class="mt-2 text-sm text-slate-600">Start issuing VAT invoices, collecting Udhaar dues, posting vouchers, and printing filing-ready reports.</p>
      </div>
    </div>
  </div>
</section>

<!-- 6. Who It's Built For -->
<section class="py-16 bg-white border-t border-slate-200/70">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 text-center">
    <h2 class="text-2xl md:text-3xl font-bold text-slate-900 mb-8">Perfect for Nepali Businesses of Every Size</h2>
    <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3.5 text-sm font-semibold text-slate-700">
      <?php
        $industries = [
            ['store', 'Kirana & Marts'],
            ['cpu', 'Electronics'],
            ['wrench', 'Hardware Shops'],
            ['coffee', 'Cafes & Bakery'],
            ['pill', 'Pharmacies'],
            ['truck', 'Wholesalers'],
        ];
        foreach ($industries as [$ic, $name]):
      ?>
        <div class="card p-4 flex flex-col items-center gap-2">
          <i data-lucide="<?= e($ic) ?>" class="w-5 h-5 text-blue-600"></i>
          <span><?= e($name) ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 7. Transparent Pricing (Synced from Super Admin Plans) -->
<section id="pricing" class="py-20 bg-slate-50 border-t border-slate-200/70">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="text-center max-w-2xl mx-auto mb-14">
      <span class="badge badge-blue mb-3">Simple Pricing</span>
      <h2 class="text-3xl md:text-4xl font-extrabold text-slate-900 tracking-tight text-balance">Honest Pricing for Nepali Businesses</h2>
      <p class="mt-3 text-slate-600">Start free with our demo store. Upgrade anytime as your team grows.</p>
    </div>
    <div class="grid md:grid-cols-3 gap-6">
      <?php if (!empty($plans)): ?>
        <?php foreach ($plans as $idx => $pl): ?>
          <?php $pop = $pl['slug'] === 'business' || ($idx === 1 && count($plans) === 3); ?>
          <div class="card p-7 flex flex-col <?= $pop ? 'border-blue-500 ring-2 ring-blue-100 relative' : '' ?>">
            <?php if ($pop): ?><span class="absolute -top-3 right-5 badge badge-blue">Most Popular</span><?php endif; ?>
            <div class="text-sm font-bold uppercase tracking-wider <?= $pop ? 'text-blue-700' : 'text-slate-600' ?>"><?= e($pl['name']) ?></div>
            <div class="mt-3 text-4xl font-extrabold text-slate-900">NPR <?= number_format((float) $pl['price_monthly'], 0) ?><span class="text-base font-normal text-slate-600">/mo</span></div>
            <div class="text-xs text-slate-600 mt-1">or NPR <?= number_format((float) $pl['price_yearly'], 0) ?>/year</div>
            <p class="mt-3 text-sm text-slate-600"><?= e($pl['description'] ?? '') ?></p>
            <ul class="mt-6 space-y-2.5 text-sm text-slate-700 flex-1">
              <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-emerald-600"></i> Up to <?= (int) $pl['max_users'] ?> team members</li>
              <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-emerald-600"></i> Up to <?= number_format((int) $pl['max_products']) ?> products</li>
              <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-emerald-600"></i> Up to <?= (int) $pl['max_businesses'] ?> business workspace(s)</li>
              <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-emerald-600"></i> POS, Udhaar, Vouchers &amp; VAT 13%</li>
              <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-emerald-600"></i> Logo, Stamp &amp; Signature on PDFs</li>
            </ul>
            <a href="<?= url('/auth/signup') ?>" class="btn <?= $pop ? 'btn-primary' : 'btn-secondary' ?> mt-7 w-full">Get Started</a>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="card p-7 col-span-full text-center text-slate-600">Plans coming soon.</div>
      <?php endif; ?>
    </div>
  </div>
</section>

<!-- 8. FAQ Section -->
<section id="faq" class="py-20 bg-white border-t border-slate-200/70">
  <div class="max-w-3xl mx-auto px-4 sm:px-6">
    <div class="text-center mb-12">
      <h2 class="text-3xl font-extrabold text-slate-900">Frequently Asked Questions</h2>
    </div>
    <div class="space-y-3">
      <?php
        $faqs = [
            ['Does it support Bikram Sambat (B.S.) dates and Nepal Fiscal Year?', 'Yes! Every bill, report, voucher, and letterhead uses Nepal\'s Shrawan–Ashadh fiscal year (e.g. 2083/84) with dual BS + AD date display.'],
            ['Can I track 13% VAT and PAN bills?', 'Yes. Choose None, PAN Registered, or VAT Registered in Settings. You get sequential invoice numbering and filing-ready VAT Schedules 7, 8, 9 & 10.'],
            ['Can I print on an 80mm thermal printer or A4 paper?', 'Yes. Every invoice has a one-click toggle between A4 Tax Invoice (with Logo, Stamp & Signature) and 80mm Thermal Receipt format.'],
            ['Does it work with eSewa, Khalti, Fonepay & Udhaar?', 'Yes. Record Cash, eSewa, Khalti, Bank Transfer/Fonepay, Card, Partial Udhaar, or Full Udhaar at the POS counter.'],
            ['Can I give separate logins to my staff and accountant?', 'Yes. Use the Team & Access module to add staff with Owner, Admin, Staff (cashier), or read-only Auditor roles.'],
        ];
        foreach ($faqs as [$q, $a]):
      ?>
        <details class="card p-5 group">
          <summary class="font-semibold text-slate-900 cursor-pointer list-none flex items-center justify-between gap-3">
            <span><?= e($q) ?></span>
            <i data-lucide="chevron-down" class="w-4 h-4 text-slate-500 shrink-0 group-open:rotate-180 transition-transform"></i>
          </summary>
          <p class="mt-3 text-sm text-slate-600 leading-relaxed"><?= e($a) ?></p>
        </details>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- 9. Final CTA Banner -->
<section class="py-20 bg-gradient-to-r from-blue-700 to-indigo-700 text-white">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 text-center">
    <h2 class="text-3xl md:text-4xl font-extrabold tracking-tight">Ready to Simplify Your Business?</h2>
    <p class="mt-4 text-blue-100 text-lg max-w-2xl mx-auto">Try the pre-loaded Himalayan Mart demo store in one click or launch your own free workspace today.</p>
    <div class="mt-8 flex flex-wrap items-center justify-center gap-3.5">
      <a href="<?= url('/auth/signup') ?>" class="btn bg-white text-blue-700 hover:bg-blue-50 px-6 py-3 text-base font-bold shadow-sm">
        Create Free Account
      </a>
      <a href="<?= url('/demo') ?>" class="btn border border-white/40 text-white hover:bg-white/10 px-6 py-3 text-base font-semibold">
        Launch One-Click Demo
      </a>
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
        b.className = 'tour-btn px-4 py-2 rounded-lg text-sm font-semibold border transition-all ' +
          (active ? 'bg-blue-600 text-white border-blue-600 shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50');
      });
      panels.forEach((p) => {
        p.classList.toggle('hidden', p.dataset.panel !== target);
      });
    });
  });
});
</script>
