<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-zinc-950">Leads &amp; Inquiries</h1>
    <p class="text-sm text-zinc-600">Contact requests and newsletter signups from the public landing page.</p>
  </div>
</div>

<div class="card overflow-hidden">
  <div class="table-wrap">
    <table class="data-table">
      <thead><tr><th>Date</th><th>Type</th><th>Name</th><th>Email</th><th>Phone</th><th>Message</th><th class="text-right">Action</th></tr></thead>
      <tbody>
        <?php if (empty($leads)): ?>
          <tr><td colspan="7" class="text-center text-zinc-500 py-10">No inquiries yet.</td></tr>
        <?php else: foreach ($leads as $l): ?>
          <tr>
            <td class="text-xs text-zinc-600 whitespace-nowrap"><?= e(date('Y-m-d', strtotime($l['created_at']))) ?></td>
            <td><span class="badge <?= $l['type'] === 'contact' ? 'badge-blue' : 'badge-slate' ?> uppercase"><?= e($l['type']) ?></span></td>
            <td class="font-medium"><?= e($l['name'] ?? '—') ?></td>
            <td class="text-xs font-mono"><?= e($l['email']) ?></td>
            <td class="text-xs text-zinc-600"><?= e($l['phone'] ?? '—') ?></td>
            <td class="text-xs text-zinc-600 max-w-xs truncate"><?= e($l['message'] ?? '—') ?></td>
            <td class="text-right">
              <form method="POST" action="<?= url('/admin/leads/' . $l['id'] . '/delete') ?>" class="inline" data-confirm="Delete this lead?">
                <?= \App\Core\Csrf::field() ?>
                <button type="submit" class="btn btn-secondary btn-sm text-red-700 hover:bg-red-50">Delete</button>
              </form>
            </td>
          </tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</div>
