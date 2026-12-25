<?php
$lang = \App\Core\I18n::locale();
?>
<!DOCTYPE html>
<html lang="<?= e($lang) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="<?= asset('favicon.svg') ?>" type="image/svg+xml">
  <link rel="icon" href="<?= asset('favicon-32.png') ?>" sizes="32x32" type="image/png">
  <link rel="apple-touch-icon" href="<?= asset('apple-touch-icon.png') ?>">
  <title><?= e($title ?? 'Inventory Lite — Simple Stock, Sales & Udhaar Management for Nepal') ?></title>
  <script>
    // Never show the marketing landing page inside an installed PWA window
    if (window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true) {
      window.location.replace('<?= url('/app/dashboard') ?>');
    }
  </script>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="bg-white text-slate-900 min-h-screen flex flex-col">
  <header class="border-b border-slate-200/80 bg-white/90 backdrop-blur sticky top-0 z-40">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between">
      <a href="<?= url('/') ?>" class="flex items-center gap-2.5">
        <div class="w-7 h-7 rounded-md bg-zinc-900 flex items-center justify-center text-white">
          <i data-lucide="boxes" class="w-3.5 h-3.5"></i>
        </div>
        <span class="font-bold text-[15px] tracking-tight text-zinc-900">Inventory Lite</span>
      </a>
      <nav class="hidden md:flex items-center gap-6 text-sm font-medium text-slate-600">
        <a href="<?= url('/#tour') ?>" class="hover:text-slate-900"><?= e(t('nav_screenshots')) ?></a>
        <a href="<?= url('/#modules') ?>" class="hover:text-slate-900"><?= e(t('nav_features')) ?></a>
        <a href="<?= url('/#pricing') ?>" class="hover:text-slate-900"><?= e(t('nav_pricing')) ?></a>
        <a href="<?= url('/#faq') ?>" class="hover:text-slate-900"><?= e(t('nav_faq')) ?></a>
        <a href="<?= url('/demo') ?>" class="hover:text-slate-900"><?= e(t('nav_demo')) ?></a>
      </nav>
      <div class="flex items-center gap-2.5">
        <a href="<?= url('/lang/' . ($lang === 'en' ? 'ne' : 'en')) ?>" class="btn btn-secondary btn-sm text-xs">
          <?= $lang === 'en' ? 'नेपाली' : 'EN' ?>
        </a>
        <?php if (\App\Core\Auth::check()): ?>
          <a href="<?= url('/app/dashboard') ?>" class="btn btn-primary btn-sm"><?= e(t('nav_open_app')) ?></a>
        <?php else: ?>
          <a href="<?= url('/auth/login') ?>" class="btn btn-secondary btn-sm"><?= e(t('nav_signin')) ?></a>
          <a href="<?= url('/auth/signup') ?>" class="btn btn-primary btn-sm"><?= e(t('nav_start_free')) ?></a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="flex-1">
    <?= $content ?>
  </main>

  <footer class="border-t border-slate-200 bg-slate-50 py-10">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 flex flex-col sm:flex-row items-center justify-between gap-4 text-sm text-slate-500">
      <div>&copy; <?= date('Y') ?> Inventory Lite Nepal. Rebuilt with PHP 8 &amp; MySQL.</div>
      <div class="flex items-center gap-5">
        <a href="<?= url('/demo') ?>" class="hover:text-slate-900">Demo</a>
        <a href="<?= url('/auth/login') ?>" class="hover:text-slate-900">Login</a>
        <a href="<?= url('/auth/signup') ?>" class="hover:text-slate-900">Sign Up</a>
      </div>
    </div>
  </footer>
  <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
