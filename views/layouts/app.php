<?php
use App\Core\Auth;
use App\Core\BsDate;
use App\Core\I18n;
$lang = I18n::locale();
$user = Auth::user();
$biz = Auth::business();
$memberships = Auth::memberships();
$role = Auth::role();
$isPlatformAdmin = Auth::isPlatformAdmin();
$impersonating = Auth::isImpersonating();
$flashes = consume_flashes();

$navGroups = [
    [
        'label' => t('grp_workspace'),
        'items' => [
            ['label' => t('dashboard'), 'href' => '/app/dashboard', 'icon' => 'layout-dashboard', 'exact' => false],
        ],
    ],
    [
        'label' => t('grp_sales'),
        'items' => [
            ['label' => t('pos_terminal'), 'href' => '/app/sales/new', 'icon' => 'shopping-cart', 'exact' => true],
            ['label' => t('quotations'), 'href' => '/app/quotations', 'icon' => 'file-spreadsheet', 'exact' => false],
            ['label' => t('sales_invoices'), 'href' => '/app/sales', 'icon' => 'receipt', 'exact' => true],
            ['label' => t('customers'), 'href' => '/app/customers', 'icon' => 'users', 'exact' => false],
            ['label' => t('party_ledger'), 'href' => '/app/party-ledger', 'icon' => 'book-user', 'exact' => false],
            ['label' => t('udhaar'), 'href' => '/app/credit', 'icon' => 'wallet', 'exact' => false],
        ],
    ],
    [
        'label' => t('grp_purchasing'),
        'items' => [
            ['label' => t('purchases'), 'href' => '/app/purchases', 'icon' => 'shopping-bag', 'roles' => ['owner', 'admin', 'auditor']],
            ['label' => t('suppliers'), 'href' => '/app/suppliers', 'icon' => 'truck', 'roles' => ['owner', 'admin', 'auditor']],
        ],
    ],
    [
        'label' => t('grp_inventory'),
        'items' => [
            ['label' => t('products'), 'href' => '/app/products', 'icon' => 'package', 'exact' => false],
            ['label' => t('categories'), 'href' => '/app/categories', 'icon' => 'folder-tree', 'exact' => false],
            ['label' => t('stock_management'), 'href' => '/app/stock', 'icon' => 'boxes', 'exact' => false],
        ],
    ],
    [
        'label' => t('grp_finance'),
        'items' => [
            ['label' => t('income_expense'), 'href' => '/app/income-expense', 'icon' => 'arrow-left-right', 'roles' => ['owner', 'admin', 'auditor']],
            ['label' => t('vouchers'), 'href' => '/app/vouchers', 'icon' => 'book-open', 'roles' => ['owner', 'admin', 'auditor']],
            ['label' => t('recurring'), 'href' => '/app/recurring', 'icon' => 'repeat', 'roles' => ['owner', 'admin', 'auditor']],
            ['label' => t('payroll'), 'href' => '/app/payroll', 'icon' => 'users-round', 'roles' => ['owner', 'admin', 'auditor']],
            ['label' => t('other_income'), 'href' => '/app/incomes', 'icon' => 'trending-up', 'roles' => ['owner', 'admin', 'auditor']],
            ['label' => t('expenses'), 'href' => '/app/expenses', 'icon' => 'banknote', 'roles' => ['owner', 'admin', 'auditor']],
            ['label' => t('tax_invoices'), 'href' => '/app/invoices', 'icon' => 'file-text', 'exact' => false],
            ['label' => t('assets'), 'href' => '/app/assets', 'icon' => 'monitor', 'roles' => ['owner', 'admin', 'auditor']],
        ],
    ],
    [
        'label' => t('grp_office'),
        'items' => [
            ['label' => t('report_center'), 'href' => '/app/reports', 'icon' => 'bar-chart-3', 'roles' => ['owner', 'admin', 'auditor']],
            ['label' => t('proposal_writer'), 'href' => '/app/proposals', 'icon' => 'file-signature', 'roles' => ['owner', 'admin', 'staff']],
            ['label' => t('letterhead'), 'href' => '/app/letterhead', 'icon' => 'mail', 'roles' => ['owner', 'admin', 'staff']],
            ['label' => t('memos'), 'href' => '/app/memos', 'icon' => 'scroll-text', 'roles' => ['owner', 'admin', 'staff']],
        ],
    ],
    [
        'label' => t('grp_admin'),
        'items' => [
            ['label' => t('team_access'), 'href' => '/app/team', 'icon' => 'users', 'roles' => ['owner', 'admin']],
            ['label' => t('audit_compliance'), 'href' => '/app/audit', 'icon' => 'shield-check', 'roles' => ['owner', 'admin', 'auditor']],
            ['label' => t('settings'), 'href' => '/app/settings', 'icon' => 'settings', 'roles' => ['owner', 'admin']],
        ],
    ],
];
    if ($isPlatformAdmin) {
        array_unshift($navGroups, [
            'label' => 'PLATFORM',
            'items' => [
                ['label' => 'Platform Dashboard', 'href' => '/admin/dashboard', 'icon' => 'shield-check', 'exact' => true],
                ['label' => 'Tenants', 'href' => '/admin/tenants', 'icon' => 'building-2'],
                ['label' => 'Users', 'href' => '/admin/users', 'icon' => 'users'],
                ['label' => 'Audit Trail', 'href' => '/admin/actions', 'icon' => 'scroll-text'],
            ],
        ]);
    }
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
  <link rel="manifest" href="<?= url('/app-manifest.webmanifest') ?>">
  <meta name="theme-color" content="#18181b">
  <meta name="apple-mobile-web-app-capable" content="yes">
  <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
  <meta name="apple-mobile-web-app-title" content="Inventory Lite">
  <link rel="icon" href="<?= asset('favicon.svg') ?>" type="image/svg+xml">
  <link rel="icon" href="<?= asset('favicon-32.png') ?>" sizes="32x32" type="image/png">
  <link rel="apple-touch-icon" href="<?= asset('apple-touch-icon.png') ?>">
  <title><?= e($title ?? 'Inventory Lite') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.4/dist/chart.umd.min.js"></script>
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex">

  <!-- Desktop Sidebar -->
  <aside class="no-print hidden md:flex flex-col w-[260px] bg-white border-r border-slate-200/90 shrink-0 min-h-screen sticky top-0 h-screen">
    <div class="h-14 px-4 flex items-center justify-between border-b border-slate-200/80 shrink-0">
      <a href="<?= url('/app/dashboard') ?>" class="flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-md bg-zinc-900 flex items-center justify-center text-white font-bold">
          <i data-lucide="boxes" class="w-3.5 h-3.5"></i>
        </div>
        <div class="leading-tight">
          <div class="font-bold text-zinc-900 text-[13px] tracking-tight">Inventory Lite</div>
          <div class="text-[11px] font-medium text-zinc-500"><?= e(t('brand_sub')) ?></div>
        </div>
      </a>
    </div>

    <!-- Business Switcher -->
    <div class="px-3 py-2.5 border-b border-slate-100 shrink-0">
      <?php if (count($memberships) > 1): ?>
        <form method="POST" action="<?= url('/app/switch-business') ?>">
          <?= \App\Core\Csrf::field() ?>
          <select name="business_id" onchange="this.form.submit()" class="input text-xs font-semibold py-1.5 bg-slate-50">
            <?php foreach ($memberships as $m): ?>
              <option value="<?= (int) $m['business_id'] ?>" <?= (int) $m['business_id'] === (int) ($biz['id'] ?? 0) ? 'selected' : '' ?>>
                <?= e($m['name']) ?> (<?= e($m['role']) ?>)
              </option>
            <?php endforeach; ?>
          </select>
        </form>
      <?php else: ?>
        <div class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg bg-slate-50 border border-slate-200/70">
          <div class="w-7 h-7 rounded-md bg-blue-100 text-blue-700 flex items-center justify-center shrink-0">
            <i data-lucide="building-2" class="w-3.5 h-3.5"></i>
          </div>
          <div class="min-w-0">
            <div class="text-xs font-semibold text-slate-900 truncate"><?= e($biz['name'] ?? 'Business') ?></div>
            <div class="text-xs text-slate-600 capitalize"><?= e($role) ?> · <?= e($biz['tax_registration_type'] ?? 'NONE') ?></div>
          </div>
        </div>
      <?php endif; ?>
    </div>

    <!-- Nav Groups -->
    <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-4">
      <?php foreach ($navGroups as $group): ?>
        <div>
          <div class="px-2.5 mb-1.5 text-[11px] font-semibold tracking-wider text-slate-600 uppercase"><?= e($group['label']) ?></div>
          <div class="space-y-0.5">
            <?php foreach ($group['items'] as $item): ?>
              <?php if (isset($item['roles']) && !in_array($role, $item['roles'], true)) continue; ?>
              <?php $active = is_active($item['href'], (bool) ($item['exact'] ?? false)); ?>
              <a href="<?= url($item['href']) ?>"
                 class="flex items-center gap-2.5 px-2.5 py-1.5 rounded-md text-[13px] font-medium transition-colors border-l-2 <?= $active ? 'border-zinc-900 bg-zinc-100 text-zinc-950 font-semibold' : 'border-transparent text-zinc-600 hover:bg-zinc-50 hover:text-zinc-900' ?>">
                <i data-lucide="<?= e($item['icon']) ?>" class="w-4 h-4 shrink-0 <?= $active ? 'text-zinc-900' : 'text-zinc-400' ?>"></i>
                <span class="truncate"><?= e($item['label']) ?></span>
              </a>
            <?php endforeach; ?>
          </div>
        </div>
      <?php endforeach; ?>
    </nav>

    <!-- User Footer -->
    <div class="p-3 border-t border-slate-100 shrink-0">
      <div class="flex items-center justify-between gap-2 px-2 py-1.5">
        <div class="min-w-0">
          <div class="text-xs font-semibold text-slate-800 truncate"><?= e($user['name'] ?? '') ?></div>
          <div class="text-xs text-slate-600 truncate"><?= e($user['email'] ?? '') ?></div>
          <?php if ($isPlatformAdmin): ?>
            <div class="text-[10px] font-semibold text-blue-600">Platform Admin</div>
          <?php endif; ?>
        </div>
        <form method="POST" action="<?= url('/auth/logout') ?>">
          <?= \App\Core\Csrf::field() ?>
          <button type="submit" title="<?= e(t('logout')) ?>" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors">
            <i data-lucide="log-out" class="w-4 h-4"></i>
          </button>
        </form>
      </div>
    </div>
  </aside>

  <!-- Mobile Drawer -->
  <div id="mobile-drawer" class="no-print hidden fixed inset-0 z-50 md:hidden">
    <div class="absolute inset-0 bg-slate-900/40" data-drawer-toggle></div>
    <div class="relative w-72 max-w-[85vw] bg-white h-full shadow-xl flex flex-col">
      <div class="h-14 px-4 flex items-center justify-between border-b border-slate-200">
        <span class="font-bold text-slate-900">Inventory Lite</span>
        <button data-drawer-toggle class="p-1.5 rounded-lg text-slate-500 hover:bg-slate-100">
          <i data-lucide="x" class="w-5 h-5"></i>
        </button>
      </div>
      <nav class="flex-1 overflow-y-auto p-3 space-y-4">
        <?php foreach ($navGroups as $group): ?>
          <div>
            <div class="px-2 mb-1 text-[11px] font-semibold tracking-wider text-slate-600 uppercase"><?= e($group['label']) ?></div>
            <?php foreach ($group['items'] as $item): ?>
              <?php if (isset($item['roles']) && !in_array($role, $item['roles'], true)) continue; ?>
              <a href="<?= url($item['href']) ?>" class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-sm font-medium text-slate-700 hover:bg-slate-100">
                <i data-lucide="<?= e($item['icon']) ?>" class="w-4 h-4 text-slate-400"></i>
                <?= e($item['label']) ?>
              </a>
            <?php endforeach; ?>
          </div>
        <?php endforeach; ?>
      </nav>
    </div>
  </div>

  <!-- Main Content Area -->
  <div class="flex-1 flex flex-col min-w-0">
    <!-- Top Header -->
    <header class="no-print h-14 bg-white border-b border-slate-200/80 px-4 md:px-6 flex items-center justify-between sticky top-0 z-30">
      <div class="flex items-center gap-3 min-w-0">
        <button data-drawer-toggle class="md:hidden p-1.5 rounded-lg text-slate-600 hover:bg-slate-100">
          <i data-lucide="menu" class="w-5 h-5"></i>
        </button>
        <div class="hidden sm:flex items-center gap-2 text-xs text-slate-600 bg-slate-100 px-2.5 py-1 rounded-full">
          <i data-lucide="calendar" class="w-3.5 h-3.5 text-blue-600"></i>
          <span class="font-medium"><?= e($lang === 'ne' ? BsDate::format(null, 'ne') : BsDate::format(null, 'medium')) ?> BS</span>
          <span class="text-slate-400">·</span>
          <span><?= e(t('fy_short')) ?> <?= e($lang === 'ne' ? BsDate::toNepaliDigits(BsDate::currentFiscalYear()) : BsDate::currentFiscalYear()) ?></span>
        </div>
      </div>

      <div class="flex items-center gap-2">
        <span id="offlineBadge" class="hidden badge badge-amber text-xs">Offline</span>
        <button type="button" id="pwaInstallBtn" class="hidden btn btn-secondary btn-sm text-xs">
          <i data-lucide="download" class="w-3.5 h-3.5"></i>
          <span class="hidden sm:inline">Install App</span>
        </button>
        <?php if ($isPlatformAdmin && !$impersonating): ?>
          <a href="<?= url('/admin/dashboard') ?>" class="btn btn-secondary btn-sm text-xs font-semibold">
            <i data-lucide="shield-check" class="w-3.5 h-3.5"></i>
            <span class="hidden sm:inline">Platform Console</span>
          </a>
        <?php endif; ?>
        <a href="<?= url('/app/sales/new') ?>" class="btn btn-primary btn-sm">
          <i data-lucide="plus" class="w-3.5 h-3.5"></i>
          <span class="hidden sm:inline"><?= e(t('new_sale')) ?></span>
        </a>
        <a href="<?= url('/lang/' . ($lang === 'en' ? 'ne' : 'en')) ?>" class="btn btn-secondary btn-sm text-xs font-semibold">
          <?= $lang === 'en' ? 'नेपाली' : 'EN' ?>
        </a>
      </div>
    </header>

    <!-- Live SaaS Global Announcements -->
    <?php
      $__announcements = [];
      try {
          $__announcements = \App\Core\Database::fetchAll('SELECT title, message, level FROM saas_announcements WHERE is_active = 1 ORDER BY id DESC LIMIT 2');
      } catch (\Throwable) {}
    ?>
    <?php if (!empty($__announcements)): ?>
      <div class="no-print px-4 md:px-6 pt-3 space-y-2">
        <?php foreach ($__announcements as $__a): ?>
          <?php
            $__cls = match ($__a['level'] ?? 'info') {
                'warning' => 'bg-amber-50 border-amber-200 text-amber-900',
                'success' => 'bg-green-50 border-green-200 text-green-900',
                default => 'bg-zinc-100 border-zinc-200 text-zinc-900',
            };
          ?>
          <div class="flex items-center gap-2.5 px-4 py-2 rounded-lg border text-xs <?= $__cls ?>">
            <i data-lucide="megaphone" class="w-3.5 h-3.5 shrink-0"></i>
            <span><strong><?= e($__a['title']) ?>:</strong> <?= e($__a['message']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Flash Notifications -->
    <?php if (!empty($flashes)): ?>
      <div class="no-print px-4 md:px-6 pt-4 space-y-2">
        <?php foreach ($flashes as $f): ?>
          <?php
            $cls = match ($f['type'] ?? 'info') {
                'success' => 'bg-green-50 border-green-200 text-green-800',
                'error' => 'bg-red-50 border-red-200 text-red-800',
                'warning' => 'bg-amber-50 border-amber-200 text-amber-800',
                default => 'bg-blue-50 border-blue-200 text-blue-800',
            };
          ?>
          <div class="flash-toast flex items-center justify-between gap-2 px-4 py-2.5 rounded-lg border text-sm font-medium <?= $cls ?>">
            <span><?= e($f['message']) ?></span>
            <button type="button" onclick="this.parentElement.remove()" class="opacity-60 hover:opacity-100">&times;</button>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <!-- Page Content -->
    <main class="flex-1 p-4 md:p-6 pb-24 md:pb-6 max-w-[1440px] w-full mx-auto">
      <?php if ($impersonating): ?>
        <div class="mb-4 rounded-lg bg-amber-50 border border-amber-300 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
          <div class="flex items-center gap-2 text-amber-900">
            <i data-lucide="eye" class="w-4 h-4 shrink-0"></i>
            <span><strong>Impersonation mode:</strong> you are viewing <strong><?= e($biz['name'] ?? 'this workspace') ?></strong> as platform administrator.</span>
          </div>
          <form method="POST" action="<?= url('/admin/exit-impersonation') ?>">
            <?= \App\Core\Csrf::field() ?>
            <button type="submit" class="text-xs font-bold text-amber-900 underline hover:no-underline">Exit workspace</button>
          </form>
        </div>
      <?php endif; ?>

      <?= $content ?>
    </main>
  </div>

  <!-- Mobile Bottom Navigation Bar (PWA Thumb Navigation) -->
  <nav aria-label="Mobile Navigation" class="no-print md:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-zinc-200 grid grid-cols-5 h-16 pb-[env(safe-area-inset-bottom)]">
    <?php
      $mNav = [
          ['/app/dashboard', 'layout-dashboard', t('dashboard'), false],
          ['/app/sales/new', 'shopping-cart', 'POS', true],
          ['/app/sales', 'receipt', 'Sales', true],
          ['/app/credit', 'wallet', 'Udhaar', false],
      ];
      foreach ($mNav as [$href, $ic, $lbl, $exact]):
        $act = is_active($href, $exact);
    ?>
      <a href="<?= url($href) ?>" class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-medium <?= $act ? 'text-zinc-950 font-semibold' : 'text-zinc-500' ?>">
        <i data-lucide="<?= e($ic) ?>" class="w-5 h-5 <?= $act ? 'text-zinc-950' : 'text-zinc-400' ?>"></i>
        <span class="truncate max-w-[68px]"><?= e($lbl) ?></span>
      </a>
    <?php endforeach; ?>
    <button type="button" data-drawer-toggle class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-medium text-zinc-500">
      <i data-lucide="menu" class="w-5 h-5 text-zinc-400"></i>
      <span>Menu</span>
    </button>
  </nav>

  <script src="<?= asset('js/app.js') ?>"></script>
  <script>
  (() => {
    // Register Service Worker strictly for /app/* scope (landing page is NOT a PWA)
    if ('serviceWorker' in navigator) {
      navigator.serviceWorker.register('<?= url('/app-sw.js') ?>', { scope: '<?= url('/app/') ?>' }).catch(() => {});
    }
    const offBadge = document.getElementById('offlineBadge');
    const syncOnline = () => { if (offBadge) offBadge.classList.toggle('hidden', navigator.onLine); };
    window.addEventListener('online', syncOnline);
    window.addEventListener('offline', syncOnline);
    syncOnline();

    let deferredPrompt = null;
    const installBtn = document.getElementById('pwaInstallBtn');
    window.addEventListener('beforeinstallprompt', (e) => {
      e.preventDefault();
      deferredPrompt = e;
      if (installBtn) installBtn.classList.remove('hidden');
    });
    installBtn?.addEventListener('click', async () => {
      if (!deferredPrompt) return;
      deferredPrompt.prompt();
      await deferredPrompt.userChoice;
      deferredPrompt = null;
      installBtn.classList.add('hidden');
    });
  })();
  </script>
</body>
</html>
