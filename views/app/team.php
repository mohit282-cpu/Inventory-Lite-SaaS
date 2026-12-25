<?php
$myRole = \App\Core\Auth::role();
$myId = \App\Core\Auth::userId();
$canManage = in_array($myRole, ['owner', 'admin'], true);
?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
  <div>
    <h1 class="text-2xl font-bold text-slate-900">Team &amp; Access</h1>
    <p class="text-sm text-slate-600">Manage staff accounts, roles, and permissions for this workspace.</p>
  </div>
  <?php if ($canManage): ?>
    <button type="button" data-modal-open="addMemberModal" class="btn btn-primary btn-sm">
      <i data-lucide="user-plus" class="w-4 h-4"></i> Add Team Member
    </button>
  <?php endif; ?>
</div>

<div class="grid lg:grid-cols-3 gap-6">
  <div class="card overflow-hidden lg:col-span-2">
    <div class="px-5 py-3.5 border-b font-semibold text-slate-900">Workspace Members (<?= count($members) ?>)</div>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th>Member</th><th>Phone</th><th>Role</th><th>Joined</th><th class="text-right">Action</th></tr></thead>
        <tbody>
          <?php foreach ($members as $m): ?>
            <tr>
              <td>
                <div class="font-semibold text-slate-900"><?= e($m['name']) ?><?= (int) $m['user_id'] === $myId ? ' <span class="text-xs text-blue-700">(You)</span>' : '' ?></div>
                <div class="text-xs text-slate-600"><?= e($m['email']) ?></div>
              </td>
              <td class="text-xs text-slate-600"><?= e($m['phone'] ?? '—') ?></td>
              <td>
                <?php if ($myRole === 'owner' && (int) $m['user_id'] !== $myId): ?>
                  <form method="POST" action="<?= url('/app/team/' . $m['id'] . '/role') ?>" class="inline">
                    <?= \App\Core\Csrf::field() ?>
                    <select name="role" onchange="this.form.submit()" class="input py-1 px-2 text-xs w-28">
                      <?php foreach (['admin', 'staff', 'auditor'] as $r): ?>
                        <option value="<?= $r ?>" <?= $m['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </form>
                <?php else: ?>
                  <span class="badge <?= $m['role'] === 'owner' ? 'badge-blue' : ($m['role'] === 'admin' ? 'badge-green' : 'badge-slate') ?> uppercase"><?= e($m['role']) ?></span>
                <?php endif; ?>
              </td>
              <td class="text-xs text-slate-600 whitespace-nowrap"><?= e(bs_date($m['created_at'])) ?></td>
              <td class="text-right">
                <?php if ($myRole === 'owner' && (int) $m['user_id'] !== $myId && $m['role'] !== 'owner'): ?>
                  <form method="POST" action="<?= url('/app/team/' . $m['id'] . '/remove') ?>" class="inline" data-confirm="Remove <?= e($m['name']) ?> from this workspace?">
                    <?= \App\Core\Csrf::field() ?>
                    <button type="submit" class="btn btn-secondary btn-sm text-red-700 hover:bg-red-50">Remove</button>
                  </form>
                <?php else: ?>
                  <span class="text-xs text-slate-500">—</span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Role Permissions Reference -->
  <div class="card p-5 space-y-3 text-xs">
    <h2 class="font-bold text-sm text-slate-900 border-b pb-2">Role Permissions Matrix</h2>
    <div><span class="badge badge-blue uppercase">Owner</span> <span class="text-slate-600 block mt-1">Full access including billing, team roles, branding, settings, and cancellations.</span></div>
    <div><span class="badge badge-green uppercase">Admin</span> <span class="text-slate-600 block mt-1">Manage sales, purchasing, inventory, vouchers, payroll, settings &amp; add staff.</span></div>
    <div><span class="badge badge-slate uppercase">Staff</span> <span class="text-slate-600 block mt-1">POS billing, quotations, customers, Udhaar collection, products &amp; office letters.</span></div>
    <div><span class="badge badge-amber uppercase">Auditor</span> <span class="text-slate-600 block mt-1">View-only access to reports, registers, VAT summary, vouchers &amp; audit trail.</span></div>
  </div>
</div>

<?php if ($canManage): ?>
<div id="addMemberModal" class="modal-backdrop">
  <div class="modal-panel p-6">
    <div class="flex items-center justify-between mb-4">
      <h2 class="text-lg font-bold text-slate-900">Add / Invite Team Member</h2>
      <button type="button" data-modal-close class="text-slate-500 hover:text-slate-800 text-xl">&times;</button>
    </div>
    <form method="POST" action="<?= url('/app/team') ?>" class="space-y-3.5">
      <?= \App\Core\Csrf::field() ?>
      <div><label class="label">Full Name *</label><input type="text" name="name" required class="input" placeholder="e.g. Ramesh Karki"></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label class="label">Email *</label><input type="email" name="email" required class="input" placeholder="staff@shop.com.np"></div>
        <div><label class="label">Phone</label><input type="text" name="phone" class="input" placeholder="98XXXXXXXX"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div>
          <label class="label">Role *</label>
          <select name="role" class="input">
            <option value="staff">Staff (Cashier / Sales)</option>
            <option value="admin">Admin (Manager)</option>
            <option value="auditor">Auditor (Read-Only)</option>
          </select>
        </div>
        <div><label class="label">Temporary Password *</label><input type="password" name="password" required minlength="6" class="input" placeholder="Min 6 chars"></div>
      </div>
      <p class="text-xs text-slate-600">If an account with this email already exists, it will be linked directly to your workspace with the selected role.</p>
      <div class="flex justify-end gap-2 pt-2">
        <button type="button" data-modal-close class="btn btn-secondary">Cancel</button>
        <button type="submit" class="btn btn-primary">Add Member</button>
      </div>
    </form>
  </div>
</div>
<?php endif; ?>
