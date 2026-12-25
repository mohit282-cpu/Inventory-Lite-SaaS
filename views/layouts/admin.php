<?php
use App\Core\Auth;
use App\Core\Csrf;
use App\Core\I18n;

$lang = I18n::locale();
$user = Auth::user();
$flashes = consume_flashes();
$current = current_path();
$impersonatingBusiness = Auth::isImpersonating() ? Auth::business() : null;

$nav = [
    ['label' => 'Overview', 'href' => '/admin/dashboard', 'icon' => 'layout-dashboard', 'exact' => true],
    ['label' => 'Tenants', 'href' => '/admin/tenants', 'icon' => 'building-2'],
    ['label' => 'Users', 'href' => '/admin/users', 'icon' => 'users'],
    ['label' => 'Subscriptions', 'href' => '/admin/subscriptions', 'icon' => 'repeat'],
    ['label' => 'Plans & Pricing', 'href' => '/admin/plans', 'icon' => 'layers'],
    ['label' => 'SaaS Billing', 'href' => '/admin/payments', 'icon' => 'credit-card'],
    ['label' => 'Announcements', 'href' => '/admin/announcements', 'icon' => 'megaphone'],
    ['label' => 'Leads & Inquiries', 'href' => '/admin/leads', 'icon' => 'inbox'],
    ['label' => 'Audit Trail', 'href' => '/admin/actions', 'icon' => 'shield-alert'],
    ['label' => 'System Health', 'href' => '/admin/settings', 'icon' => 'activity'],
];
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="<?= asset('favicon.svg') ?>" type="image/svg+xml">
  <link rel="icon" href="<?= asset('favicon-32.png') ?>" sizes="32x32" type="image/png">
  <link rel="apple-touch-icon" href="<?= asset('apple-touch-icon.png') ?>">
  <title><?= e($title ?? 'Platform Admin — Inventory Lite') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex">

  <!-- Desktop Sidebar -->
  <aside class="hidden md:flex flex-col w-[260px] bg-white border-r border-slate-200/90 shrink-0 min-h-screen sticky top-0 h-screen">
    <div class="h-14 px-4 flex items-center justify-between border-b border-slate-200/80 shrink-0">
      <a href="<?= url('/admin/dashboard') ?>" class="flex items-center gap-2.5">
        <div class="w-8 h-8 rounded-lg bg-slate-900 flex items-center justify-center text-white font-bold shadow-sm">
          <i data-lucide="shield-check" class="w-4 h-4"></i>
        </div>
        <div class="leading-tight">
          <div class="font-bold text-slate-900 text-sm tracking-tight">Inventory Lite</div>
          <div class="text-[11px] font-medium text-slate-600 uppercase tracking-wider">Platform Admin</div>
        </div>
      </a>
    </div>

    <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-4">
      <div>
        <div class="px-2.5 mb-1.5 text-[11px] font-semibold tracking-wider text-slate-600 uppercase">Platform</div>
        <div class="space-y-0.5">
          <?php foreach ($nav as $item): ?>
            <?php $active = is_active($item['href'], (bool) ($item['exact'] ?? false)); ?>
            <a href="<?= url($item['href']) ?>"
               class="flex items-center gap-2.5 px-2.5 py-2 rounded-lg text-[13px] font-medium transition-colors <?= $active ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' ?>">
              <i data-lucide="<?= e($item['icon']) ?>" class="w-4 h-4 shrink-0 <?= $active ? 'text-white' : 'text-slate-400' ?>"></i>
              <span class="truncate"><?= e($item['label']) ?></span>
            </a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="px-2.5 py-3 rounded-lg bg-slate-50 border border-slate-200/70">
        <div class="flex items-center gap-2 text-[11px] text-slate-600">
          <i data-lucide="info" class="w-3.5 h-3.5 text-slate-400 shrink-0"></i>
          <span>Tenants are isolated businesses. All actions are audited.</span>
        </div>
      </div>
    </nav>

    <div class="p-3 border-t border-slate-100 shrink-0">
      <div class="flex items-center justify-between gap-2 px-2 py-1.5">
        <div class="min-w-0">
          <div class="text-xs font-semibold text-slate-800 truncate"><?= e($user['name'] ?? '') ?></div>
          <div class="text-xs text-slate-600 truncate"><?= e($user['email'] ?? '') ?></div>
        </div>
        <form method="POST" action="<?= url('/auth/logout') ?>">
          <?= Csrf::field() ?>
          <button type="submit" title="<?= e(t('logout')) ?>" class="p-1.5 rounded-lg text-slate-400 hover:text-red-600 hover:bg-red-50 transition-colors">
            <i data-lucide="log-out" class="w-4 h-4"></i>
          </button>
        </form>
      </div>
    </div>
  </aside>

  <!-- Main Column -->
  <div class="flex-1 flex flex-col min-w-0">
    <header class="no-print h-14 bg-white border-b border-slate-200/80 px-4 md:px-6 flex items-center justify-between sticky top-0 z-30">
      <div class="flex items-center gap-3 min-w-0">
        <button data-drawer-toggle class="md:hidden p-1.5 rounded-lg text-slate-600 hover:bg-slate-100">
          <i data-lucide="menu" class="w-5 h-5"></i>
        </button>
        <div class="flex items-center gap-2 text-xs text-slate-600 bg-slate-100 px-2.5 py-1 rounded-full">
          <i data-lucide="shield-check" class="w-3.5 h-3.5 text-slate-500"></i>
          <span class="font-medium">Platform Console</span>
          <span class="text-slate-400">·</span>
          <span><?= e(date('M j, Y')) ?></span>
        </div>
      </div>

      <div class="flex items-center gap-2.5">
        <a href="<?= url('/') ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-sm text-xs font-semibold">
          <i data-lucide="globe" class="w-3.5 h-3.5"></i>
          <span class="hidden sm:inline">Public site</span>
        </a>
        <div class="hidden sm:flex items-center gap-2 pl-2.5 border-l border-slate-200">
          <div class="text-right leading-tight">
            <div class="text-xs font-semibold text-slate-800"><?= e($user['name'] ?? '') ?></div>
            <div class="text-[10px] text-slate-500">Platform Administrator</div>
          </div>
          <div class="w-8 h-8 rounded-full bg-blue-100 text-blue-700 flex items-center justify-center text-xs font-bold">
            <?= e(strtoupper(substr((string) ($user['name'] ?? 'A'), 0, 1))) ?>
          </div>
        </div>
      </div>
    </header>

    <!-- Mobile Nav -->
    <div class="md:hidden bg-white border-b border-slate-200 px-3 py-2 overflow-x-auto no-print">
      <div class="flex gap-1.5">
        <?php foreach ($nav as $item): ?>
          <?php $active = is_active($item['href'], (bool) ($item['exact'] ?? false)); ?>
          <a href="<?= url($item['href']) ?>" class="shrink-0 px-3 py-1.5 rounded-lg text-xs font-semibold <?= $active ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600' ?>">
            <?= e($item['label']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    </div>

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
          <div class="flex items-center justify-between gap-2 px-4 py-2.5 rounded-lg border text-sm font-medium <?= $cls ?>">
            <span><?= e($f['message']) ?></span>
            <button type="button" onclick="this.parentElement.remove()" class="opacity-60 hover:opacity-100">&times;</button>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if ($impersonatingBusiness): ?>
      <div class="no-print px-4 md:px-6 pt-4">
        <div class="rounded-lg bg-amber-50 border border-amber-300 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
          <div class="flex items-center gap-2 text-amber-900">
            <i data-lucide="eye" class="w-4 h-4 shrink-0"></i>
            <span><strong>Impersonation mode:</strong> you are viewing <strong><?= e($impersonatingBusiness['name'] ?? 'this workspace') ?></strong> as platform administrator.</span>
          </div>
          <form method="POST" action="<?= url('/admin/exit-impersonation') ?>">
            <?= Csrf::field() ?>
            <button type="submit" class="text-xs font-bold text-amber-900 underline hover:no-underline">Exit workspace</button>
          </form>
        </div>
      </div>
    <?php endif; ?>

    <!-- Page Content -->
    <main class="flex-1 p-4 md:p-6 max-w-[1400px] w-full mx-auto pb-10">
      <?= $content ?>
    </main>
  </div>

  <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>