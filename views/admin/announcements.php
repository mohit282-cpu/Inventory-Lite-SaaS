<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Global Announcements</h1>
    <p class="text-sm text-slate-500">Broadcast live notice banners to every tenant shop&rsquo;s dashboard.</p>
  </div>
  <button type="button" data-modal-open="addAnnModal" class="btn btn-primary btn-sm">
    <i data-lucide="megaphone" class="w-4 h-4"></i> New Announcement
  </button>
</div>

<div class="space-y-3">
  <?php if (empty($announcements)): ?>
    <div class="card p-10 text-center text-slate-400">No announcements created yet.</div>
  <?php else: foreach ($announcements as $a): ?>
    <div class="card p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <div class="flex items-center gap-2">
          <span class="badge <?= $a['level'] === 'warning' ? 'badge-amber' : ($a['level'] === 'success' ? 'badge-green' : 'badge-blue') ?> uppercase"><?= e($a['level']) ?></span>
          <span class="badge <?= $a['is_active'] ? 'badge-green' : 'badge-slate' ?>"><?= $a['is_active'] ? 'LIVE' : 'OFF' ?></span>
          <span class="text-xs text-slate-400"><?= e($a['created_at']) ?></span>
        </div>
        <h3 class="font-bold text-slate-900 mt-1.5"><?= e($a['title']) ?></h3>
        <p class="text-sm text-slate-600 mt-0.5"><?= e($a['message']) ?></p>
      </div>
      <div class="flex items-center gap-2 shrink-0">
        <form method="POST" action="<?= url('/admin/announcements/' . $a['id'] . '/toggle') ?>">
          <?= \App\Core\Csrf::field() ?>
          <button type="submit" class="btn btn-secondary btn-sm"><?= $a['is_active'] ? 'Disable' : 'Enable' ?></button>
        </form>
        <form method="POST" action="<?= url('/admin/announcements/' . $a['id'] . '/delete') ?>" data-confirm="Delete this announcement?">
          <?= \App\Core\Csrf::field() ?>
          <button type="submit" class="btn btn-danger btn-sm">Delete</button>
        </form>
      </div>
    </div>
  <?php endforeach; endif; ?>
</div>

<div id="addAnnModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Publish Global Announcement</h2>
      <button type="button" data-modal-close class="text-slate-400 hover:text-slate-700 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/admin/announcements') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div><label class="label">Title *</label><input type="text" name="title" required class="input" placeholder="e.g. Scheduled Maintenance"></div>
      <div>
        <label class="label">Level</label>
        <select name="level" class="input">
          <option value="info">Info (Blue)</option>
          <option value="success">Success (Green)</option>
          <option value="warning">Warning (Amber)</option>
        </select>
      </div>
      <div><label class="label">Message *</label><textarea name="message" rows="3" required class="input" placeholder="Short notice visible to all tenants..."></textarea></div>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Publish Now</button>
      </div>
    </form>
  </div>
</div>
