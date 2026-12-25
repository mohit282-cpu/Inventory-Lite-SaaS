<?php
$flashes = consume_flashes();
?>
<!DOCTYPE html>
<html lang="<?= e(\App\Core\I18n::locale()) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <link rel="icon" href="<?= asset('favicon.svg') ?>" type="image/svg+xml">
  <link rel="icon" href="<?= asset('favicon-32.png') ?>" sizes="32x32" type="image/png">
  <link rel="apple-touch-icon" href="<?= asset('apple-touch-icon.png') ?>">
  <title><?= e($title ?? 'Sign In — Inventory Lite') ?></title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="bg-slate-50 min-h-screen flex flex-col justify-center items-center p-4">
  <a href="<?= url('/') ?>" class="flex items-center gap-2.5 mb-6">
    <div class="w-9 h-9 rounded-lg bg-zinc-900 flex items-center justify-center text-white shadow-md">
      <i data-lucide="boxes" class="w-5 h-5"></i>
    </div>
    <div>
      <div class="font-bold text-slate-900 text-lg leading-tight">Inventory Lite</div>
      <div class="text-[11px] text-slate-500">Stock, Sales &amp; Udhaar for Nepal</div>
    </div>
  </a>

  <div class="w-full max-w-md card p-6 md:p-8">
    <?php foreach ($flashes as $f): ?>
      <div class="mb-4 px-3.5 py-2.5 rounded-lg border text-sm font-medium <?= ($f['type'] ?? '') === 'error' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-green-50 border-green-200 text-green-700' ?>">
        <?= e($f['message']) ?>
      </div>
    <?php endforeach; ?>
    <?= $content ?>
  </div>

  <p class="mt-6 text-xs text-slate-400">
    &copy; <?= date('Y') ?> Inventory Lite · Built with PHP &amp; MySQL
  </p>
  <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
