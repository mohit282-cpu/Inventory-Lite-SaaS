<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-zinc-950">System Health &amp; Exports</h1>
    <p class="text-sm text-zinc-600">Live PHP/MySQL server status, database metrics, and platform-wide CSV backups.</p>
  </div>
  <a href="<?= url('/admin/export/tenants') ?>" class="btn btn-primary btn-sm">
    <i data-lucide="download" class="w-4 h-4"></i> Export All Tenants CSV
  </a>
</div>

<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
  <div class="card p-5"><div class="text-xs font-semibold uppercase text-zinc-500">PHP Version</div><div class="mt-2 text-2xl font-bold text-zinc-950 font-mono"><?= e(PHP_VERSION) ?></div><div class="text-xs text-emerald-700 mt-1">Running</div></div>
  <div class="card p-5"><div class="text-xs font-semibold uppercase text-zinc-500">MySQL Database</div><div class="mt-2 text-2xl font-bold text-zinc-950 tabular-nums"><?= (int) $dbTables ?> Tables</div><div class="text-xs text-zinc-600 mt-1">Size: <?= e($dbSizeMb) ?> MB</div></div>
  <div class="card p-5"><div class="text-xs font-semibold uppercase text-zinc-500">Total Platform GMV</div><div class="mt-2 text-2xl font-bold text-zinc-950 tabular-nums"><?= e(money($totalGmv, 'NPR')) ?></div><div class="text-xs text-zinc-600 mt-1"><?= (int) $totalBills ?> total bills</div></div>
  <div class="card p-5"><div class="text-xs font-semibold uppercase text-zinc-500">Timezone / Locale</div><div class="mt-2 text-xl font-bold text-zinc-950">Asia/Kathmandu</div><div class="text-xs text-zinc-600 mt-1">UTC+05:45 · FY <?= e(\App\Core\BsDate::currentFiscalYear()) ?></div></div>
</div>

<div class="grid lg:grid-cols-2 gap-6">
  <div class="card overflow-hidden">
    <div class="px-5 py-3.5 border-b font-semibold text-zinc-950">Database Table Inventory</div>
    <div class="table-wrap max-h-96 overflow-y-auto">
      <table class="data-table">
        <thead><tr><th>Table Name</th><th class="text-right">Rows</th><th class="text-right">Size (KB)</th></tr></thead>
        <tbody>
          <?php foreach ($tables as $t): ?>
            <tr>
              <td class="font-mono text-xs"><?= e($t['table_name']) ?></td>
              <td class="text-right tabular-nums"><?= number_format((int) $t['table_rows']) ?></td>
              <td class="text-right tabular-nums text-zinc-600"><?= number_format((float) $t['size_kb'], 1) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card p-6 space-y-4">
    <h2 class="font-bold text-zinc-950">Platform Exports &amp; Shortcuts</h2>
    <p class="text-sm text-zinc-600">Download backups or jump straight to key administration screens.</p>
    <div class="grid sm:grid-cols-2 gap-3">
      <a href="<?= url('/admin/export/tenants') ?>" class="btn btn-secondary justify-start"><i data-lucide="building-2" class="w-4 h-4"></i> Tenants CSV</a>
      <a href="<?= url('/admin/export/users') ?>" class="btn btn-secondary justify-start"><i data-lucide="users" class="w-4 h-4"></i> Users CSV</a>
      <a href="<?= url('/admin/payments') ?>" class="btn btn-secondary justify-start"><i data-lucide="credit-card" class="w-4 h-4"></i> Billing Ledger</a>
      <a href="<?= url('/admin/actions') ?>" class="btn btn-secondary justify-start"><i data-lucide="shield-alert" class="w-4 h-4"></i> Platform Audit</a>
    </div>
    <div class="pt-4 border-t text-xs text-zinc-600 space-y-1">
      <div><strong>Server Software:</strong> <?= e($_SERVER['SERVER_SOFTWARE'] ?? 'CLI / PHP') ?></div>
      <div><strong>Memory Limit:</strong> <?= e(ini_get('memory_limit')) ?> · <strong>Max Upload:</strong> <?= e(ini_get('upload_max_filesize')) ?></div>
      <div><strong>Extensions:</strong> PDO MySQL (<?= extension_loaded('pdo_mysql') ? 'OK' : 'Missing' ?>), Fileinfo (<?= extension_loaded('fileinfo') ? 'OK' : 'Missing' ?>), OpenSSL (<?= extension_loaded('openssl') ? 'OK' : 'Missing' ?>)</div>
    </div>
  </div>
</div>
