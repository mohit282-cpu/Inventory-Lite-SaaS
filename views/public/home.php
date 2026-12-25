<!-- Hero -->
<section class="relative overflow-hidden bg-gradient-to-b from-blue-50/70 via-white to-white pt-16 pb-20 md:pt-24 md:pb-28">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 text-center">
    <span class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-blue-100 text-blue-700 text-xs font-semibold mb-6">
      <i data-lucide="sparkles" class="w-3.5 h-3.5"></i>
      Made for Nepali Shops &amp; SMEs · BS Calendar &amp; VAT 13% Ready
    </span>
    <h1 class="text-4xl md:text-6xl font-extrabold tracking-tight text-slate-900 max-w-4xl mx-auto leading-[1.1]">
      Simple Stock, Sales &amp; <span class="text-blue-600">Udhaar</span> Management for Nepal
    </h1>
    <p class="mt-6 text-lg md:text-xl text-slate-600 max-w-2xl mx-auto leading-relaxed">
      Manage inventory, POS billing, customer Udhaar khata, supplier purchases, expenses, and VAT tax invoices in one fast PHP &amp; MySQL system.
    </p>
    <div class="mt-9 flex flex-wrap items-center justify-center gap-3.5">
      <a href="<?= url('/auth/signup') ?>" class="btn btn-primary px-6 py-3 text-base shadow-sm">
        Start Free Workspace
        <i data-lucide="arrow-right" class="w-4 h-4"></i>
      </a>
      <a href="<?= url('/demo') ?>" class="btn btn-secondary px-6 py-3 text-base">
        <i data-lucide="play-circle" class="w-4 h-4 text-blue-600"></i>
        Try Live Demo
      </a>
    </div>
    <div class="mt-6 text-xs text-slate-500">
      Supports eSewa · Khalti · Cash · Bank Transfer · Full Udhaar · Bikram Sambat (B.S.) Dates
    </div>
  </div>
</section>

<!-- Features -->
<section id="features" class="py-20 bg-white border-t border-slate-100">
  <div class="max-w-7xl mx-auto px-4 sm:px-6">
    <div class="text-center max-w-2xl mx-auto mb-14">
      <h2 class="text-3xl font-bold text-slate-900 tracking-tight">Everything a Nepali Shop Owner Needs</h2>
      <p class="mt-3 text-slate-600">Built for kirana stores, electronics shops, hardware dealers, cafes, and wholesalers across Nepal.</p>
    </div>
    <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
      <?php
      $features = [
          ['shopping-cart', 'Fast POS Billing', 'Search products by name, SKU, or barcode. Apply discounts, toggle 13% VAT, accept eSewa, Khalti, Cash or Udhaar in seconds.'],
          ['wallet', 'Smart Udhaar Khata', 'Track every customer receivable balance automatically, record partial payments with FIFO settlement, and view full history.'],
          ['boxes', 'Real-Time Stock Control', 'Row-locked MySQL transactions prevent overselling. Automatic low-stock alerts and immutable stock movement audit logs.'],
          ['file-text', 'Tax Invoices & Thermal Print', 'Sequential fiscal-year invoice numbering (e.g. INV-83/84-0001) with clean A4 & 80mm thermal receipt printing.'],
          ['truck', 'Suppliers & Purchases', 'Manage wholesale suppliers, record purchase bills with automatic stock-in, and track outstanding payables.'],
          ['shield-check', 'Audit & VAT Reports', 'Sales register, purchase register, output vs input VAT summary, P&L profit overview, and one-click CSV exports.'],
      ];
      foreach ($features as [$icon, $title, $desc]):
      ?>
        <div class="card p-6 hover:border-blue-200 transition-colors">
          <div class="w-10 h-10 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center mb-4">
            <i data-lucide="<?= e($icon) ?>" class="w-5 h-5"></i>
          </div>
          <h3 class="font-semibold text-slate-900 text-lg mb-2"><?= e($title) ?></h3>
          <p class="text-sm text-slate-600 leading-relaxed"><?= e($desc) ?></p>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- Pricing -->
<section id="pricing" class="py-20 bg-slate-50 border-t border-slate-200/70">
  <div class="max-w-6xl mx-auto px-4 sm:px-6">
    <div class="text-center max-w-2xl mx-auto mb-14">
      <h2 class="text-3xl font-bold text-slate-900 tracking-tight">Simple, Transparent Pricing for Nepal</h2>
      <p class="mt-3 text-slate-600">Self-hosted PHP + MySQL rebuild with zero cloud vendor lock-in.</p>
    </div>
    <div class="grid md:grid-cols-3 gap-6">
      <div class="card p-7 flex flex-col">
        <div class="text-sm font-semibold text-slate-500 uppercase">Starter</div>
        <div class="mt-3 text-4xl font-extrabold text-slate-900">NPR 699<span class="text-base font-normal text-slate-500">/mo</span></div>
        <p class="mt-2 text-sm text-slate-600">Ideal for single-counter kirana &amp; retail shops.</p>
        <ul class="mt-6 space-y-2.5 text-sm text-slate-700 flex-1">
          <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-600"></i> Unlimited Products &amp; Sales</li>
          <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-600"></i> Customer Udhaar Khata</li>
          <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-600"></i> BS Dates &amp; Thermal Receipts</li>
        </ul>
        <a href="<?= url('/auth/signup') ?>" class="btn btn-secondary mt-7 w-full">Get Started</a>
      </div>

      <div class="card p-7 flex flex-col border-blue-500 ring-2 ring-blue-100 relative">
        <span class="absolute -top-3 right-5 badge badge-blue">Most Popular</span>
        <div class="text-sm font-semibold text-blue-600 uppercase">Business</div>
        <div class="mt-3 text-4xl font-extrabold text-slate-900">NPR 1,499<span class="text-base font-normal text-slate-500">/mo</span></div>
        <p class="mt-2 text-sm text-slate-600">Full VAT, purchasing &amp; multi-user team control.</p>
        <ul class="mt-6 space-y-2.5 text-sm text-slate-700 flex-1">
          <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-600"></i> Everything in Starter</li>
          <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-600"></i> Suppliers &amp; Purchase Orders</li>
          <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-600"></i> VAT 13% Register &amp; Audit Center</li>
          <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-600"></i> Role-Based Access (Owner/Admin/Staff)</li>
        </ul>
        <a href="<?= url('/auth/signup') ?>" class="btn btn-primary mt-7 w-full">Start Free Trial</a>
      </div>

      <div class="card p-7 flex flex-col">
        <div class="text-sm font-semibold text-slate-500 uppercase">Enterprise</div>
        <div class="mt-3 text-4xl font-extrabold text-slate-900">NPR 2,999<span class="text-base font-normal text-slate-500">/mo</span></div>
        <p class="mt-2 text-sm text-slate-600">Multi-branch wholesale &amp; dedicated MySQL.</p>
        <ul class="mt-6 space-y-2.5 text-sm text-slate-700 flex-1">
          <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-600"></i> Multi-Business Switcher</li>
          <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-600"></i> Store Assets &amp; Full Exports</li>
          <li class="flex items-center gap-2"><i data-lucide="check" class="w-4 h-4 text-green-600"></i> Priority Local Support</li>
        </ul>
        <a href="<?= url('/demo') ?>" class="btn btn-secondary mt-7 w-full">Try Demo First</a>
      </div>
    </div>
  </div>
</section>
