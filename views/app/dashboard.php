<?php
$biz = \App\Core\Auth::business();
$cur = $biz['currency'] ?? 'NPR';
$channels = $metrics['payment_channels'] ?? [];
$topProducts = $metrics['top_products'] ?? [];
?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <div class="text-[11px] font-semibold uppercase tracking-wider text-blue-600 mb-0.5"><?= e(t('dash_eyebrow')) ?></div>
    <h1 class="text-2xl font-bold text-slate-900 tracking-tight"><?= e(t('welcome_back')) ?>, <?= e(\App\Core\Auth::user()['name'] ?? 'Store Owner') ?></h1>
    <p class="text-sm text-slate-500"><?= e(t('dash_sub')) ?> <strong><?= e($biz['name'] ?? '') ?></strong> <?= e(t('today_label')) ?> · <?= e(\App\Core\I18n::locale() === 'ne' ? \App\Core\BsDate::format(null, 'ne') : \App\Core\BsDate::format(null, 'medium')) ?> BS</p>
  </div>
  <div class="flex items-center gap-2">
    <a href="<?= url('/app/products') ?>" class="btn btn-secondary btn-sm">
      <i data-lucide="package-plus" class="w-4 h-4"></i> <?= e(t('add_product')) ?>
    </a>
    <a href="<?= url('/app/sales/new') ?>" class="btn btn-primary btn-sm">
      <i data-lucide="shopping-cart" class="w-4 h-4"></i> <?= e(t('open_pos')) ?>
    </a>
  </div>
</div>

<!-- 6 KPI Cards (matches live Inventory Lite dashboard) -->
<div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 mb-5">
  <div class="card p-5">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider"><?= e(t('today_sales')) ?></span>
      <span class="w-8 h-8 rounded-lg bg-zinc-100 text-zinc-700 flex items-center justify-center"><i data-lucide="trending-up" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-2.5 text-2xl font-bold text-slate-900"><?= e(money($metrics['today_sales'], $cur)) ?></div>
    <div class="mt-1 text-xs text-slate-500"><?= (int) $metrics['today_count'] > 0 ? (int) $metrics['today_count'] . ' sale(s) recorded today' : 'No sales recorded today' ?></div>
  </div>

  <div class="card p-5">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider"><?= e(t('month_sales')) ?></span>
      <span class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-600 flex items-center justify-center"><i data-lucide="calendar-check" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-2.5 text-2xl font-bold text-slate-900"><?= e(money($metrics['month_sales'], $cur)) ?></div>
    <div class="mt-1 text-xs text-slate-500"><?= (int) $metrics['month_count'] ?> bill(s) · VAT: <?= e(money($metrics['month_vat'], $cur)) ?></div>
  </div>

  <div class="card p-5">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider"><?= e(t('cataloged_products')) ?></span>
      <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center"><i data-lucide="package" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-2.5 text-2xl font-bold text-slate-900"><?= (int) $metrics['sku_count'] ?></div>
    <div class="mt-1 text-xs text-slate-500 flex items-center gap-2">
      <a href="<?= url('/app/stock') ?>" class="<?= $metrics['low_stock_count'] > 0 ? 'text-amber-700 font-semibold' : 'text-slate-500' ?> hover:underline"><?= (int) $metrics['low_stock_count'] ?> Low Stock</a>
      <span>&bull;</span>
      <a href="<?= url('/app/stock') ?>" class="<?= $metrics['out_of_stock_count'] > 0 ? 'text-red-600 font-semibold' : 'text-slate-500' ?> hover:underline"><?= (int) $metrics['out_of_stock_count'] ?> Out of Stock</a>
    </div>
  </div>

  <div class="card p-5">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider"><?= e(t('today_expenses')) ?></span>
      <span class="w-8 h-8 rounded-lg bg-rose-50 text-rose-600 flex items-center justify-center"><i data-lucide="arrow-down-right" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-2.5 text-2xl font-bold text-slate-900"><?= e(money($metrics['today_expenses'], $cur)) ?></div>
    <div class="mt-1 text-xs text-slate-500"><?= (int) $metrics['today_expense_count'] > 0 ? (int) $metrics['today_expense_count'] . ' expense(s) today' : 'No expenses recorded today' ?></div>
  </div>

  <div class="card p-5">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider"><?= e(t('monthly_expenses')) ?></span>
      <span class="w-8 h-8 rounded-lg bg-slate-100 text-slate-600 flex items-center justify-center"><i data-lucide="banknote" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-2.5 text-2xl font-bold text-slate-900"><?= e(money($metrics['month_expenses'], $cur)) ?></div>
    <div class="mt-1 text-xs text-slate-500">Supplier Payable: <?= e(money($metrics['total_payable'], $cur)) ?></div>
  </div>

  <div class="card p-5">
    <div class="flex items-center justify-between">
      <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider"><?= e(t('total_udhaar')) ?></span>
      <span class="w-8 h-8 rounded-lg bg-amber-50 text-amber-600 flex items-center justify-center"><i data-lucide="wallet" class="w-4 h-4"></i></span>
    </div>
    <div class="mt-2.5 text-2xl font-bold text-amber-700"><?= e(money($metrics['total_udhaar'], $cur)) ?></div>
    <div class="mt-1 text-xs text-slate-500 flex items-center justify-between">
      <span>From <?= (int) $metrics['customer_count'] ?> registered customers</span>
      <a href="<?= url('/app/credit') ?>" class="text-zinc-900 font-semibold underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900">View Receivables</a>
    </div>
  </div>
</div>

<!-- Financial Notice Banner -->
<div class="mb-6 px-4 py-3 rounded-lg bg-zinc-50 border border-zinc-200 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm">
  <div class="flex items-center gap-2.5 text-zinc-800">
    <i data-lucide="info" class="w-4 h-4 text-blue-600 shrink-0"></i>
    <span><strong><?= e(t('notice_label')) ?></strong> <?= e(t('dash_notice')) ?></span>
  </div>
  <a href="<?= url('/app/audit') ?>" class="text-xs font-semibold text-zinc-900 underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900 whitespace-nowrap"><?= e(t('view_financial_details')) ?> &rarr;</a>
</div>

<!-- Charts Row: Revenue Trend + Payment Methods Share -->
<div class="grid lg:grid-cols-3 gap-6 mb-6">
  <div class="card p-5 lg:col-span-2">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h2 class="font-semibold text-slate-900"><?= e(t('sales_trend')) ?></h2>
        <p class="text-xs text-slate-500"><?= e(t('sales_trend_sub')) ?></p>
      </div>
      <span class="badge badge-blue"><?= e($cur) ?></span>
    </div>
    <div class="h-64">
      <canvas id="salesTrendChart"></canvas>
    </div>
  </div>

  <div class="card p-5 flex flex-col">
    <div class="mb-3">
      <h2 class="font-semibold text-slate-900"><?= e(t('payment_methods')) ?></h2>
      <p class="text-xs text-slate-500"><?= e(t('payment_methods_sub')) ?></p>
    </div>
    <?php if (empty($channels)): ?>
      <div class="flex-1 flex items-center justify-center text-sm text-slate-400 py-8">No payment data yet.</div>
    <?php else: ?>
      <div class="h-40 mb-4">
        <canvas id="paymentShareChart"></canvas>
      </div>
      <div class="space-y-2 text-xs">
        <?php foreach ($channels as $ch): ?>
          <div class="flex items-center justify-between gap-2">
            <span class="font-medium text-slate-700 truncate"><?= e($ch['label']) ?></span>
            <div class="flex items-center gap-2 shrink-0">
              <span class="text-slate-400"><?= number_format($ch['pct'], 1) ?>%</span>
              <span class="font-semibold text-slate-900"><?= e(money($ch['total'], $cur)) ?></span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Top-Selling Products + Low Stock Alerts -->
<div class="grid lg:grid-cols-2 gap-6 mb-6">
  <div class="card p-5">
    <div class="flex items-center justify-between mb-4">
      <div>
        <h2 class="font-semibold text-slate-900"><?= e(t('top_products')) ?></h2>
        <p class="text-xs text-slate-500"><?= e(t('top_products_sub')) ?></p>
      </div>
      <a href="<?= url('/app/products') ?>" class="text-xs text-zinc-900 font-medium underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900">Catalog</a>
    </div>
    <?php if (empty($topProducts)): ?>
      <div class="py-8 text-center text-sm text-slate-400">No product sales yet.</div>
    <?php else: ?>
      <div class="divide-y divide-slate-100">
        <?php foreach ($topProducts as $idx => $tp): ?>
          <div class="py-2.5 flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
              <span class="w-6 h-6 rounded-full bg-zinc-100 text-zinc-900 text-xs font-bold flex items-center justify-center shrink-0"><?= $idx + 1 ?></span>
              <span class="text-sm font-semibold text-slate-900 truncate"><?= e($tp['name']) ?></span>
            </div>
            <div class="text-right shrink-0">
              <div class="text-sm font-bold text-slate-900"><?= e(money($tp['revenue'], $cur)) ?></div>
              <div class="text-[11px] text-slate-500"><?= qty($tp['units']) ?> unit(s)</div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>

  <div class="card p-5 flex flex-col">
    <div class="flex items-center justify-between mb-3">
      <h2 class="font-semibold text-slate-900"><?= e(t('low_stock_alerts')) ?></h2>
      <a href="<?= url('/app/stock') ?>" class="text-xs text-zinc-900 font-medium underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900">View Inventory &rarr;</a>
    </div>
    <?php if (empty($lowStock)): ?>
      <div class="flex-1 flex flex-col items-center justify-center text-center py-8 text-slate-500">
        <i data-lucide="check-circle-2" class="w-8 h-8 text-green-500 mb-2"></i>
        <p class="text-sm font-medium text-green-700">All stock levels are within healthy thresholds.</p>
      </div>
    <?php else: ?>
      <div class="divide-y divide-slate-100">
        <?php foreach ($lowStock as $p): ?>
          <div class="py-2.5 flex items-center justify-between gap-2">
            <div class="min-w-0">
              <div class="text-sm font-medium text-slate-800 truncate"><?= e($p['name']) ?></div>
              <div class="text-xs text-slate-500"><?= e($p['sku']) ?> · Alert &le; <?= qty($p['low_stock_threshold']) ?></div>
            </div>
            <span class="badge badge-red shrink-0"><?= qty($p['stock_quantity']) ?> <?= e($p['unit']) ?></span>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</div>

<!-- Recent Sales Activity + Top Debtors -->
<div class="grid lg:grid-cols-3 gap-6">
  <div class="card lg:col-span-2 overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
      <div>
        <h2 class="font-semibold text-slate-900"><?= e(t('recent_sales')) ?></h2>
        <p class="text-xs text-slate-500"><?= e(t('recent_sales_sub')) ?></p>
      </div>
      <a href="<?= url('/app/sales') ?>" class="text-xs text-zinc-900 font-medium underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900">View All</a>
    </div>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th>Sale #</th>
            <th class="text-right">Total</th>
            <th class="text-right">Paid Amount</th>
            <th>Payment Method</th>
            <th>Status</th>
            <th>Date (BS)</th>
          </tr>
        </thead>
        <tbody>
          <?php if (empty($recentSales)): ?>
            <tr><td colspan="6" class="text-center text-slate-400 py-8">No sales recorded yet.</td></tr>
          <?php else: ?>
            <?php foreach ($recentSales as $s): ?>
              <tr>
                <td><a href="<?= url('/app/sales/' . $s['id']) ?>" class="font-mono text-xs font-semibold text-zinc-900 underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900"><?= e($s['sale_number']) ?></a></td>
                <td class="text-right font-semibold"><?= e(money($s['total'], $cur)) ?></td>
                <td class="text-right text-slate-600"><?= e(money($s['paid_amount'], $cur)) ?></td>
                <td><span class="badge badge-slate"><?= e($s['payment_method']) ?></span></td>
                <td>
                  <?php if ($s['status'] === 'cancelled'): ?>
                    <span class="badge badge-red">CANCELLED</span>
                  <?php elseif ($s['status'] === 'partial_return'): ?>
                    <span class="badge badge-amber">PARTIAL RETURN</span>
                  <?php elseif ((float) $s['due_amount'] > 0): ?>
                    <span class="badge badge-amber">DUE <?= e(money($s['due_amount'], $cur)) ?></span>
                  <?php else: ?>
                    <span class="badge badge-green">COMPLETED</span>
                  <?php endif; ?>
                </td>
                <td class="text-xs text-slate-500"><?= e(bs_date($s['created_at'])) ?></td>
              </tr>
            <?php endforeach; ?>
          <?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>

  <div class="card overflow-hidden">
    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between">
      <h2 class="font-semibold text-slate-900"><?= e(t('top_debtors')) ?></h2>
      <a href="<?= url('/app/credit') ?>" class="text-xs text-zinc-900 font-medium underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900">Collect</a>
    </div>
    <div class="divide-y divide-slate-100 px-5">
      <?php if (empty($topDebtors)): ?>
        <div class="py-8 text-center text-sm text-slate-400">No pending Udhaar balances.</div>
      <?php else: ?>
        <?php foreach ($topDebtors as $c): ?>
          <a href="<?= url('/app/customers/' . $c['id']) ?>" class="py-3 flex items-center justify-between gap-2 hover:opacity-80">
            <div class="min-w-0">
              <div class="text-sm font-medium text-slate-800 truncate"><?= e($c['name']) ?></div>
              <div class="text-xs text-slate-500"><?= e($c['phone'] ?? 'No phone') ?></div>
            </div>
            <div class="text-sm font-bold text-amber-700 shrink-0"><?= e(money($c['total_due'], $cur)) ?></div>
          </a>
        <?php endforeach; ?>
      <?php endif; ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  if (!window.Chart) return;

  const trendCtx = document.getElementById('salesTrendChart');
  if (trendCtx) {
    new Chart(trendCtx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($metrics['trend_labels']) ?>,
        datasets: [{
          label: 'Sales',
          data: <?= json_encode($metrics['trend_series']) ?>,
          backgroundColor: '#18181b',
          borderRadius: 4,
          maxBarThickness: 38,
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
          y: { beginAtZero: true, grid: { color: '#f1f5f9' } },
          x: { grid: { display: false } }
        }
      }
    });
  }

  const pmCtx = document.getElementById('paymentShareChart');
  if (pmCtx) {
    const ch = <?= json_encode($channels) ?>;
    new Chart(pmCtx, {
      type: 'doughnut',
      data: {
        labels: ch.map(c => c.label),
        datasets: [{
          data: ch.map(c => c.total),
          backgroundColor: ['#18181b', '#047857', '#b45309', '#1d4ed8', '#52525b', '#71717a', '#a1a1aa'],
          borderWidth: 2,
          borderColor: '#ffffff',
        }]
      },
      options: {
        responsive: true,
        maintainAspectRatio: false,
        cutout: '62%',
        plugins: { legend: { display: false } }
      }
    });
  }
});
</script>
