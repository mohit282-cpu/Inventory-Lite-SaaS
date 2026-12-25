<?php
$flashes = consume_flashes();
?>
<!DOCTYPE html>
<html lang="<?= e(\App\Core\I18n::locale()) ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($title ?? 'Sign In — Inventory Lite') ?></title>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700;800&family=Noto+Sans+Devanagari:wght@400;500;600;700&display=swap" rel="stylesheet">
  <script src="https://cdn.tailwindcss.com"></script>
  <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
  <link rel="stylesheet" href="<?= asset('css/app.css') ?>">
</head>
<body class="bg-zinc-50 text-zinc-900 min-h-screen grid lg:grid-cols-12">

  <!-- Left Brand / Trust Column (Desktop) -->
  <aside class="hidden lg:flex lg:col-span-5 bg-zinc-950 text-white p-10 flex-col justify-between">
    <a href="<?= url('/') ?>" class="flex items-center gap-2.5">
      <div class="w-8 h-8 rounded-md bg-white text-zinc-950 flex items-center justify-center">
        <i data-lucide="boxes" class="w-4 h-4"></i>
      </div>
      <div>
        <div class="font-bold text-sm tracking-tight">Inventory Lite</div>
        <div class="text-xs text-zinc-400">Nepal Accounting &amp; POS</div>
      </div>
    </a>

    <div class="space-y-6 max-w-sm">
      <h2 class="text-3xl font-bold tracking-tight leading-tight text-balance">
        Built for Nepali shops, wholesalers &amp; accountants.
      </h2>
      <ul class="space-y-3.5 text-sm text-zinc-300">
        <li class="flex items-start gap-3">
          <i data-lucide="calendar" class="w-4 h-4 text-zinc-400 mt-0.5 shrink-0"></i>
          <span>Bikram Sambat (B.S.) dates &amp; Shrawan–Ashadh fiscal year (<span class="font-mono">2083/84</span>) built in.</span>
        </li>
        <li class="flex items-start gap-3">
          <i data-lucide="receipt" class="w-4 h-4 text-zinc-400 mt-0.5 shrink-0"></i>
          <span>POS billing with Cash, eSewa, Khalti, Fonepay, partial &amp; full Udhaar tracking.</span>
        </li>
        <li class="flex items-start gap-3">
          <i data-lucide="shield-check" class="w-4 h-4 text-zinc-400 mt-0.5 shrink-0"></i>
          <span>16-tab Audit Center, VAT Schedules (7–10), Vouchers, Payroll &amp; Profit &amp; Loss.</span>
        </li>
        <li class="flex items-start gap-3">
          <i data-lucide="file-signature" class="w-4 h-4 text-zinc-400 mt-0.5 shrink-0"></i>
          <span>Print Tax Invoices, Proposals &amp; Letterheads with your own Logo, Stamp &amp; Signature.</span>
        </li>
      </ul>
    </div>

    <div class="text-xs text-zinc-400 flex items-center justify-between border-t border-zinc-800 pt-5">
      <span>&copy; <?= date('Y') ?> Inventory Lite</span>
      <a href="<?= url('/demo') ?>" class="text-zinc-200 hover:underline">Try demo workspace &rarr;</a>
    </div>
  </aside>

  <!-- Right Form Column -->
  <main class="lg:col-span-7 flex flex-col justify-center items-center p-5 sm:p-10">
    <!-- Mobile Brand -->
    <a href="<?= url('/') ?>" class="lg:hidden flex items-center gap-2.5 mb-6">
      <div class="w-8 h-8 rounded-md bg-zinc-900 flex items-center justify-center text-white">
        <i data-lucide="boxes" class="w-4 h-4"></i>
      </div>
      <span class="font-bold text-zinc-900 text-lg">Inventory Lite</span>
    </a>

    <div class="w-full max-w-lg card p-6 sm:p-8">
      <?php foreach ($flashes as $f): ?>
        <div class="mb-4 px-3.5 py-2.5 rounded-md border text-sm font-medium <?= ($f['type'] ?? '') === 'error' ? 'bg-red-50 border-red-200 text-red-700' : 'bg-emerald-50 border-emerald-200 text-emerald-800' ?>">
          <?= e($f['message']) ?>
        </div>
      <?php endforeach; ?>
      <?= $content ?>
    </div>

    <div class="mt-5 text-xs text-zinc-500">
      <a href="<?= url('/') ?>" class="hover:text-zinc-900">&larr; Back to home</a>
    </div>
  </main>

  <script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
