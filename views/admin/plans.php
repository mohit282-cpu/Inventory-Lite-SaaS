<?php $cur = 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">SaaS Plans &amp; Pricing</h1>
    <p class="text-sm text-slate-500">Manage subscription tiers, NPR pricing, and tenant resource limits.</p>
  </div>
  <button type="button" data-modal-open="addPlanModal" class="btn btn-primary btn-sm">
    <i data-lucide="plus" class="w-4 h-4"></i> New Plan
  </button>
</div>

<div class="grid md:grid-cols-3 gap-5">
  <?php foreach ($plans as $p): ?>
    <div class="card p-6 flex flex-col justify-between">
      <div>
        <div class="flex items-center justify-between">
          <h2 class="text-lg font-bold text-slate-900"><?= e($p['name']) ?></h2>
          <span class="badge <?= $p['is_active'] ? 'badge-green' : 'badge-slate' ?>"><?= $p['is_active'] ? 'Active' : 'Hidden' ?></span>
        </div>
        <div class="mt-3 text-3xl font-extrabold text-slate-900">
          <?= e(money($p['price_monthly'], $cur)) ?><span class="text-sm font-normal text-slate-500">/mo</span>
        </div>
        <div class="text-xs text-slate-500 mt-0.5">Yearly: <?= e(money($p['price_yearly'], $cur)) ?>/yr</div>
        <p class="mt-3 text-sm text-slate-600"><?= e($p['description'] ?? '') ?></p>
        <ul class="mt-4 space-y-1.5 text-xs text-slate-700 border-t pt-3">
          <li><strong>Max Users:</strong> <?= (int) $p['max_users'] ?></li>
          <li><strong>Max Products:</strong> <?= number_format((int) $p['max_products']) ?></li>
          <li><strong>Max Businesses:</strong> <?= (int) $p['max_businesses'] ?></li>
          <li><strong>Active Tenants:</strong> <?= (int) ($p['tenant_count'] ?? 0) ?></li>
        </ul>
      </div>
      <form method="POST" action="<?= url('/admin/plans/' . $p['id'] . '/toggle') ?>" class="mt-5">
        <?= \App\Core\Csrf::field() ?>
        <button type="submit" class="btn btn-secondary btn-sm w-full">
          <?= $p['is_active'] ? 'Hide Plan' : 'Activate Plan' ?>
        </button>
      </form>
    </div>
  <?php endforeach; ?>
</div>

<div id="addPlanModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Create SaaS Plan</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/admin/plans') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Plan Name *</label><input type="text" name="name" required class="input" placeholder="e.g. Pro"></div>
        <div><label class="label">Slug *</label><input type="text" name="slug" required class="input font-mono" placeholder="pro"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Monthly (NPR) *</label><input type="number" step="0.01" min="0" name="price_monthly" required class="input"></div>
        <div><label class="label">Yearly (NPR) *</label><input type="number" step="0.01" min="0" name="price_yearly" required class="input"></div>
      </div>
      <div class="grid grid-cols-3 gap-3">
        <div><label class="label">Max Users</label><input type="number" min="1" name="max_users" value="5" class="input"></div>
        <div><label class="label">Max Products</label><input type="number" min="1" name="max_products" value="2000" class="input"></div>
        <div><label class="label">Max Shops</label><input type="number" min="1" name="max_businesses" value="2" class="input"></div>
      </div>
      <div><label class="label">Description</label><input type="text" name="description" class="input"></div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Plan</button>
      </div>
    </form>
  </div>
</div>
