<h1 class="text-xl font-bold text-slate-900">Set up your business</h1>
<p class="text-sm text-slate-500 mt-1 mb-6">Configure your shop details for invoices, BS dates &amp; VAT.</p>

<form method="POST" action="<?= url('/onboarding') ?>" class="space-y-4">
  <?= \App\Core\Csrf::field() ?>
  <div>
    <label class="label" for="name">Business / Shop Name *</label>
    <input class="input" type="text" id="name" name="name" required placeholder="e.g. Everest Kirana Store">
  </div>
  <div class="grid grid-cols-2 gap-3">
    <div>
      <label class="label" for="phone">Phone</label>
      <input class="input" type="text" id="phone" name="phone" placeholder="01-XXXXXXX">
    </div>
    <div>
      <label class="label" for="currency">Currency</label>
      <select class="input" id="currency" name="currency">
        <option value="NPR" selected>NPR (Rs.)</option>
        <option value="INR">INR (₹)</option>
        <option value="USD">USD ($)</option>
      </select>
    </div>
  </div>
  <div>
    <label class="label" for="address">Address</label>
    <input class="input" type="text" id="address" name="address" placeholder="Kathmandu, Nepal">
  </div>
  <div class="grid grid-cols-2 gap-3">
    <div>
      <label class="label" for="tax_registration_type">Tax Registration</label>
      <select class="input" id="tax_registration_type" name="tax_registration_type">
        <option value="NONE">None / Non-VAT</option>
        <option value="PAN">PAN Registered</option>
        <option value="VAT">VAT Registered (13%)</option>
      </select>
    </div>
    <div>
      <label class="label" for="pan_number">PAN / VAT Number</label>
      <input class="input" type="text" id="pan_number" name="pan_number" placeholder="9-digit PAN/VAT">
    </div>
  </div>
  <button type="submit" class="btn btn-primary w-full py-2.5">Launch My Workspace</button>
</form>
