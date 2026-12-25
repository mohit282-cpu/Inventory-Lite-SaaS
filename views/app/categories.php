<div class="flex items-center justify-between mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Categories</h1>
    <p class="text-sm text-slate-500">Organize your product catalog for faster POS browsing.</p>
  </div>
  <button type="button" data-modal-open="addCategoryModal" class="btn btn-primary btn-sm">
    <i data-lucide="plus" class="w-4 h-4"></i> Add Category
  </button>
</div>

<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
  <?php if (empty($categories)): ?>
    <div class="card p-8 col-span-full text-center text-slate-400">No categories yet.</div>
  <?php else: ?>
    <?php foreach ($categories as $c): ?>
      <div class="card p-5 flex items-start justify-between gap-3">
        <div>
          <h3 class="font-semibold text-slate-900"><?= e($c['name']) ?></h3>
          <p class="text-xs text-slate-500 mt-1"><?= e($c['description'] ?: 'No description') ?></p>
        </div>
        <span class="badge badge-blue shrink-0"><?= (int) $c['product_count'] ?> item(s)</span>
      </div>
    <?php endforeach; ?>
  <?php endif; ?>
</div>

<div id="addCategoryModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Add Category</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/categories') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div>
        <label class="label">Category Name *</label>
        <input type="text" name="name" required class="input" placeholder="e.g. Electronics">
      </div>
      <div>
        <label class="label">Description</label>
        <input type="text" name="description" class="input" placeholder="Optional">
      </div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Save Category</button>
      </div>
    </form>
  </div>
</div>
