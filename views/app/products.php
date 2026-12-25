<?php $cur = \App\Core\Auth::business()['currency'] ?? 'NPR'; ?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Products</h1>
    <p class="text-sm text-slate-500">Manage SKUs, cost/selling prices, barcodes, and low-stock thresholds.</p>
  </div>
  <button type="button" data-modal-open="addProductModal" class="btn btn-primary btn-sm">
    <i data-lucide="plus" class="w-4 h-4"></i> Add Product
  </button>
</div>

<form method="GET" class="card p-3 mb-4 flex flex-col sm:flex-row gap-2.5">
  <input type="text" name="q" value="<?= e($search ?? '') ?>" class="input flex-1" placeholder="Search product name, SKU, or barcode...">
  <select name="category_id" class="input sm:w-48">
    <option value="">All Categories</option>
    <?php foreach ($categories as $cat): ?>
      <option value="<?= (int) $cat['id'] ?>" <?= (int) ($categoryId ?? 0) === (int) $cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-secondary">Filter</button>
</form>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead>
        <tr>
          <th>Product</th>
          <th>SKU</th>
          <th>Category</th>
          <th class="text-right">Cost</th>
          <th class="text-right">Selling</th>
          <th class="text-right">Stock</th>
          <th class="text-right">Status</th>
        </tr>
      </thead>
      <tbody>
        <?php if (empty($products)): ?>
          <tr><td colspan="7" class="text-center text-slate-400 py-10">No products found.</td></tr>
        <?php else: ?>
          <?php foreach ($products as $p): ?>
            <?php $low = (float) $p['stock_quantity'] <= (float) $p['low_stock_threshold']; ?>
            <tr>
              <td>
                <div class="font-semibold text-slate-900"><?= e($p['name']) ?></div>
                <?php if (!empty($p['barcode'])): ?><div class="text-[11px] font-mono text-slate-400"><?= e($p['barcode']) ?></div><?php endif; ?>
              </td>
              <td class="font-mono text-xs text-slate-600"><?= e($p['sku']) ?></td>
              <td class="text-xs text-slate-500"><?= e($p['category_name'] ?? 'Uncategorized') ?></td>
              <td class="text-right text-slate-600"><?= e(money($p['purchase_price'], $cur)) ?></td>
              <td class="text-right font-semibold text-slate-900"><?= e(money($p['selling_price'], $cur)) ?></td>
              <td class="text-right">
                <span class="badge <?= $low ? 'badge-red' : 'badge-green' ?>"><?= qty($p['stock_quantity']) ?> <?= e($p['unit']) ?></span>
              </td>
              <td class="text-right">
                <span class="badge <?= $p['is_active'] ? 'badge-blue' : 'badge-slate' ?>"><?= $p['is_active'] ? 'Active' : 'Inactive' ?></span>
              </td>
            </tr>
          <?php endforeach; ?>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- Add Product Modal -->
<div id="addProductModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Add New Product</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/products') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div>
        <label class="label">Product Name *</label>
        <input type="text" name="name" required class="input" placeholder="e.g. Basmati Rice 25kg">
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label">SKU (auto if blank)</label>
          <input type="text" name="sku" class="input font-mono uppercase" placeholder="RICE-25KG">
        </div>
        <div>
          <label class="label">Category</label>
          <select name="category_id" class="input">
            <option value="">Uncategorized</option>
            <?php foreach ($categories as $cat): ?>
              <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="grid grid-cols-3 gap-3">
        <div>
          <label class="label">Unit</label>
          <input type="text" name="unit" value="pcs" class="input">
        </div>
        <div>
          <label class="label">Purchase Price</label>
          <input type="number" step="0.01" min="0" name="purchase_price" value="0" class="input">
        </div>
        <div>
          <label class="label">Selling Price *</label>
          <input type="number" step="0.01" min="0" name="selling_price" required class="input">
        </div>
      </div>
      <div class="grid grid-cols-3 gap-3">
        <div>
          <label class="label">Opening Stock</label>
          <input type="number" step="0.01" min="0" name="stock_quantity" value="0" class="input">
        </div>
        <div>
          <label class="label">Low Alert Qty</label>
          <input type="number" step="0.01" min="0" name="low_stock_threshold" value="5" class="input">
        </div>
        <div>
          <label class="label">Barcode</label>
          <input type="text" name="barcode" class="input" placeholder="Optional">
        </div>
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Product</button>
      </div>
    </form>
  </div>
</div>
