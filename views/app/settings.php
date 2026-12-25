<?php
$biz = \App\Core\Auth::business();
$user = \App\Core\Auth::user();
$stab = $_GET['tab'] ?? 'business';
?>
<div class="mb-5">
  <h1 class="text-2xl font-bold text-slate-900">Settings</h1>
  <p class="text-sm text-slate-500">Manage business credentials, Nepal dual calendar, user security, and team access.</p>
</div>

<!-- 3-Tab Navigation -->
<div class="inline-flex flex-wrap gap-1.5 bg-white border border-slate-200 rounded-xl p-1.5 mb-6">
  <a href="<?= url('/app/settings?tab=business') ?>" class="px-4 py-1.5 rounded-lg text-sm font-semibold <?= !in_array($stab, ['account', 'branding'], true) ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
    1. Business Profile
  </a>
  <a href="<?= url('/app/settings?tab=branding') ?>" class="px-4 py-1.5 rounded-lg text-sm font-semibold <?= $stab === 'branding' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
    2. Logo, Stamp &amp; Signature
  </a>
  <a href="<?= url('/app/settings?tab=account') ?>" class="px-4 py-1.5 rounded-lg text-sm font-semibold <?= $stab === 'account' ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-600 hover:bg-slate-100' ?>">
    3. User Account &amp; Security
  </a>
</div>

<?php if ($stab === 'branding'): ?>
  <div class="grid md:grid-cols-3 gap-5">
    <?php
      $assets = [
          ['logo', 'Business Logo', 'Appears top-left on all PDFs, Tax Invoices & Letterheads', $biz['logo_url'] ?? ''],
          ['stamp', 'Company Stamp', 'Appears in the signature section on PDFs & Official Docs', $biz['stamp_url'] ?? ''],
          ['signature', 'Authorized Signature', 'Authorized signatory image on PDFs, Invoices & Letters', $biz['signature_url'] ?? ''],
      ];
      foreach ($assets as [$kind, $heading, $desc, $path]):
    ?>
      <div class="card p-5 flex flex-col">
        <h2 class="font-bold text-slate-900"><?= e($heading) ?> <span class="text-xs font-normal text-slate-500">(Max 2MB)</span></h2>
        <p class="text-xs text-slate-600 mt-0.5 mb-4"><?= e($desc) ?></p>

        <div class="h-32 rounded-lg border border-dashed border-slate-300 bg-slate-50 flex items-center justify-center p-3 mb-4 overflow-hidden">
          <?php if ($path): ?>
            <img src="<?= url('/' . ltrim($path, '/')) ?>" alt="<?= e($heading) ?>" class="max-h-full max-w-full object-contain">
          <?php else: ?>
            <span class="text-xs text-slate-500">No <?= e($kind) ?> uploaded</span>
          <?php endif; ?>
        </div>

        <form method="POST" action="<?= url('/app/settings/branding') ?>" enctype="multipart/form-data" class="space-y-2.5 mt-auto">
          <?= \App\Core\Csrf::field() ?>
          <input type="hidden" name="kind" value="<?= e($kind) ?>">
          <input type="file" name="image" accept="image/png,image/jpeg,image/webp" required class="block w-full text-xs text-slate-600 file:mr-2 file:py-1.5 file:px-3 file:rounded-md file:border-0 file:text-xs file:font-semibold file:bg-blue-50 file:text-blue-700 hover:file:bg-blue-100">
          <button type="submit" class="btn btn-primary btn-sm w-full">Upload <?= e(ucfirst($kind)) ?></button>
        </form>

        <?php if ($path): ?>
          <form method="POST" action="<?= url('/app/settings/branding/remove') ?>" class="mt-2" data-confirm="Remove this <?= e($kind) ?>?">
            <?= \App\Core\Csrf::field() ?>
            <input type="hidden" name="kind" value="<?= e($kind) ?>">
            <button type="submit" class="btn btn-secondary btn-sm w-full text-red-700 hover:bg-red-50">Remove</button>
          </form>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <p class="mt-4 text-xs text-slate-600">Accepted formats: PNG (recommended with transparent background for Stamp &amp; Signature), JPG, or WEBP · Max 2 MB each.</p>

<?php elseif ($stab === 'account'): ?>
  <div class="grid lg:grid-cols-2 gap-6 max-w-4xl">
    <div class="card p-6">
      <h2 class="font-bold text-slate-900 mb-4">Profile Details</h2>
      <form method="POST" action="<?= url('/app/settings/account') ?>" class="space-y-4">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="action" value="profile">
        <div><label class="label">Full Name *</label><input type="text" name="name" required value="<?= e($user['name'] ?? '') ?>" class="input"></div>
        <div><label class="label">Email Address</label><input type="email" disabled value="<?= e($user['email'] ?? '') ?>" class="input bg-slate-100 text-slate-500"></div>
        <div><label class="label">Phone</label><input type="text" name="phone" value="<?= e($user['phone'] ?? '') ?>" class="input"></div>
        <button type="submit" class="btn btn-primary">Save Profile</button>
      </form>
    </div>

    <div class="card p-6">
      <h2 class="font-bold text-slate-900 mb-4">Change Password</h2>
      <form method="POST" action="<?= url('/app/settings/account') ?>" class="space-y-4">
        <?= \App\Core\Csrf::field() ?>
        <input type="hidden" name="action" value="password">
        <div><label class="label">Current Password *</label><input type="password" name="current_password" required class="input"></div>
        <div><label class="label">New Password (min 6 chars) *</label><input type="password" name="new_password" required minlength="6" class="input"></div>
        <div><label class="label">Confirm New Password *</label><input type="password" name="confirm_password" required minlength="6" class="input"></div>
        <button type="submit" class="btn btn-primary">Update Password</button>
      </form>
    </div>
  </div>
<?php else: ?>
  <div class="grid lg:grid-cols-3 gap-6">
    <div class="lg:col-span-2 space-y-6">
      <div class="card p-6">
        <h2 class="font-bold text-slate-900 mb-1">Business Profile &amp; Tax Credentials</h2>
        <p class="text-xs text-slate-500 mb-4">Configure PAN/VAT registration, contact details, and invoice footer.</p>
        <form method="POST" action="<?= url('/app/settings') ?>" class="space-y-4">
          <?= \App\Core\Csrf::field() ?>
          <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="label">Business Name *</label><input type="text" name="name" required value="<?= e($biz['name'] ?? '') ?>" class="input"></div>
            <div><label class="label">Contact Phone</label><input type="text" name="phone" value="<?= e($biz['phone'] ?? '') ?>" class="input"></div>
          </div>
          <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="label">Email</label><input type="email" name="email" value="<?= e($biz['email'] ?? '') ?>" class="input"></div>
            <div><label class="label">Business Address</label><input type="text" name="address" value="<?= e($biz['address'] ?? '') ?>" class="input"></div>
          </div>
          <div class="grid sm:grid-cols-3 gap-4">
            <div>
              <label class="label">Tax Registration Type</label>
              <select name="tax_registration_type" class="input">
                <?php foreach (['NONE' => 'None / Non-VAT', 'PAN' => 'PAN Registered', 'VAT' => 'VAT Registered (13%)'] as $k => $v): ?>
                  <option value="<?= $k ?>" <?= ($biz['tax_registration_type'] ?? '') === $k ? 'selected' : '' ?>><?= $v ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div><label class="label">PAN / VAT Number</label><input type="text" name="pan_number" value="<?= e($biz['pan_number'] ?? '') ?>" class="input font-mono"></div>
            <div><label class="label">VAT Rate (%)</label><input type="number" step="0.01" name="vat_rate" value="<?= e($biz['vat_rate'] ?? '13.00') ?>" class="input"></div>
          </div>
          <div>
            <label class="label">Invoice Footer Note</label>
            <textarea name="invoice_footer" rows="2" class="input"><?= e($biz['invoice_footer'] ?? '') ?></textarea>
          </div>
          <button type="submit" class="btn btn-primary">Save Business Credentials</button>
        </form>
      </div>

      <!-- Nepal Dual Calendar Settings (matches live app) -->
      <div class="card p-6">
        <h2 class="font-bold text-slate-900 mb-1">Nepal Dual Calendar Settings</h2>
        <p class="text-xs text-slate-500 mb-4">Set Bikram Sambat (BS) or Gregorian (AD) display mode for invoices and reports.</p>
        <form method="POST" action="<?= url('/app/settings/calendar') ?>" class="space-y-4">
          <?= \App\Core\Csrf::field() ?>
          <div class="grid sm:grid-cols-2 gap-3 text-sm">
            <label class="flex items-start gap-2.5 p-3 rounded-lg border cursor-pointer <?= ($biz['date_format'] ?? 'BS_AD') === 'BS_AD' ? 'border-blue-500 bg-blue-50/50' : 'border-slate-200' ?>">
              <input type="radio" name="date_format" value="BS_AD" <?= ($biz['date_format'] ?? 'BS_AD') === 'BS_AD' ? 'checked' : '' ?> class="mt-1">
              <span><strong>BS + AD Dual Display</strong><br><span class="text-xs text-slate-500"><?= e(\App\Core\BsDate::format(null, 'medium')) ?> BS (<?= date('M j, Y') ?> AD)</span></span>
            </label>
            <label class="flex items-start gap-2.5 p-3 rounded-lg border cursor-pointer <?= ($biz['date_format'] ?? 'BS_AD') === 'BS_ONLY' ? 'border-blue-500 bg-blue-50/50' : 'border-slate-200' ?>">
              <input type="radio" name="date_format" value="BS_ONLY" <?= ($biz['date_format'] ?? 'BS_AD') === 'BS_ONLY' ? 'checked' : '' ?> class="mt-1">
              <span><strong>Bikram Sambat (BS) Only</strong><br><span class="text-xs text-slate-500"><?= e(\App\Core\BsDate::format(null, 'medium')) ?> BS</span></span>
            </label>
          </div>
          <button type="submit" class="btn btn-secondary">Save Calendar Preferences</button>
        </form>
      </div>
    </div>

    <div class="space-y-6">
      <div class="card p-6 text-sm space-y-2">
        <h2 class="font-bold text-slate-900 mb-2">Workspace Summary</h2>
        <div class="flex justify-between"><span class="text-slate-500">Business ID</span><span class="font-mono">#<?= (int) ($biz['id'] ?? 0) ?></span></div>
        <div class="flex justify-between"><span class="text-slate-500">Role</span><span class="badge badge-blue capitalize"><?= e(\App\Core\Auth::role()) ?></span></div>
        <div class="flex justify-between"><span class="text-slate-500">Currency</span><strong><?= e($biz['currency'] ?? 'NPR') ?></strong></div>
        <div class="flex justify-between"><span class="text-slate-500">Timezone</span><span>Asia/Kathmandu</span></div>
      </div>

      <div class="card p-6">
        <h2 class="font-bold text-slate-900 mb-3">Team Members</h2>
        <div class="divide-y divide-slate-100">
          <?php foreach ($members as $m): ?>
            <div class="py-2.5 flex items-center justify-between gap-2">
              <div class="min-w-0">
                <div class="text-sm font-semibold text-slate-900 truncate"><?= e($m['name']) ?></div>
                <div class="text-xs text-slate-500 truncate"><?= e($m['email']) ?></div>
              </div>
              <span class="badge badge-blue capitalize"><?= e($m['role']) ?></span>
            </div>
          <?php endforeach; ?>
        </div>
        <div class="mt-4 pt-3 border-t border-slate-100 text-xs text-slate-500">
          Stack: <strong>PHP <?= PHP_VERSION ?></strong> + <strong>MySQL (InnoDB)</strong>
        </div>
      </div>
    </div>
  </div>
<?php endif; ?>
