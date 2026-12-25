<!-- Step Progress (2 of 2) -->
<div class="flex items-center gap-2 text-xs font-medium mb-6">
  <span class="inline-flex items-center gap-1.5 text-emerald-700 font-semibold">
    <span class="w-5 h-5 rounded-full bg-emerald-600 text-white text-xs flex items-center justify-center">&#10003;</span>
    Account
  </span>
  <span class="flex-1 h-px bg-emerald-500"></span>
  <span class="inline-flex items-center gap-1.5 text-zinc-950 font-semibold">
    <span class="w-5 h-5 rounded-full bg-zinc-900 text-white text-xs flex items-center justify-center">2</span>
    Business Setup
  </span>
</div>

<h1 class="text-2xl font-bold tracking-tight text-zinc-950">Set up your business</h1>
<p class="text-sm text-zinc-600 mt-1 mb-5">These details appear on your Tax Invoices, Receipts &amp; Letterheads. You can edit them anytime in Settings.</p>

<form method="POST" action="<?= url('/onboarding') ?>" class="space-y-4">
  <?= \App\Core\Csrf::field() ?>

  <div>
    <label class="label" for="obName">Business / Shop Name *</label>
    <input class="input" type="text" id="obName" name="name" required placeholder="e.g. Everest Kirana Store Pvt. Ltd." autofocus>
  </div>

  <div class="grid sm:grid-cols-2 gap-3.5">
    <div>
      <label class="label" for="obPhone">Contact Phone</label>
      <input class="input" type="text" id="obPhone" name="phone" placeholder="01-XXXXXXX / 98XXXXXXXX">
    </div>
    <div>
      <label class="label" for="currency">Base Currency</label>
      <select class="input" id="currency" name="currency">
        <option value="NPR" selected>NPR — Nepalese Rupee (Rs.)</option>
        <option value="INR">INR — Indian Rupee (₹)</option>
        <option value="USD">USD — US Dollar ($)</option>
        <option value="EUR">EUR — Euro (€)</option>
      </select>
    </div>
  </div>

  <div>
    <label class="label" for="obAddress">Shop Address</label>
    <input class="input" type="text" id="obAddress" name="address" placeholder="e.g. New Baneshwor, Kathmandu">
  </div>

  <!-- Visual Tax Registration Selector -->
  <div>
    <label class="label">Tax Registration Type (Nepal)</label>
    <div class="grid grid-cols-3 gap-2.5" id="taxPicker">
      <?php
        $opts = [
            ['NONE', 'Non-VAT', 'VAT OFF by default'],
            ['PAN', 'PAN', 'PAN bills, VAT OFF'],
            ['VAT', 'VAT (13%)', '13% VAT ON default'],
        ];
        foreach ($opts as $i => [$val, $lbl, $sub]):
      ?>
        <label class="tax-opt border rounded-md p-2.5 cursor-pointer transition-colors <?= $i === 0 ? 'border-zinc-900 bg-zinc-50' : 'border-zinc-200 hover:border-zinc-400' ?>">
          <input type="radio" name="tax_registration_type" value="<?= $val ?>" <?= $i === 0 ? 'checked' : '' ?> class="sr-only">
          <div class="text-xs font-bold text-zinc-950"><?= e($lbl) ?></div>
          <div class="text-xs text-zinc-500 mt-0.5"><?= e($sub) ?></div>
        </label>
      <?php endforeach; ?>
    </div>
  </div>

  <div id="panWrap" class="hidden">
    <label class="label" for="obPan">PAN / VAT Registration Number</label>
    <input class="input font-mono" type="text" id="obPan" name="pan_number" placeholder="9-digit IRD PAN/VAT number">
  </div>

  <!-- Live Mini Invoice Header Preview -->
  <div class="rounded-md border border-dashed border-zinc-300 bg-zinc-50 px-4 py-3 text-xs">
    <div class="text-zinc-500 uppercase font-semibold tracking-wider mb-1">Invoice Header Preview</div>
    <div class="font-bold text-sm text-zinc-950" id="prevObName">Your Business Name</div>
    <div class="text-zinc-600" id="prevObMeta">Kathmandu, Nepal</div>
  </div>

  <button type="submit" class="btn btn-primary w-full py-2.5 text-[15px]">
    Launch My Workspace &rarr;
  </button>
</form>

<script>
(() => {
  const nameIn = document.getElementById('obName');
  const addrIn = document.getElementById('obAddress');
  const panIn = document.getElementById('obPan');
  const panWrap = document.getElementById('panWrap');
  const prevName = document.getElementById('prevObName');
  const prevMeta = document.getElementById('prevObMeta');
  let selectedTax = 'NONE';

  function updatePreview() {
    prevName.textContent = nameIn.value.trim() || 'Your Business Name';
    const parts = [];
    if (addrIn.value.trim()) parts.push(addrIn.value.trim());
    if (selectedTax !== 'NONE') {
      parts.push(selectedTax + (panIn.value.trim() ? ': ' + panIn.value.trim() : ' Registered'));
    }
    prevMeta.textContent = parts.length ? parts.join(' · ') : 'Address & tax info will appear here';
  }

  document.querySelectorAll('.tax-opt').forEach((lbl) => {
    lbl.addEventListener('click', () => {
      const radio = lbl.querySelector('input[type="radio"]');
      selectedTax = radio.value;
      document.querySelectorAll('.tax-opt').forEach((l) => {
        const active = l === lbl;
        l.className = 'tax-opt border rounded-md p-2.5 cursor-pointer transition-colors ' +
          (active ? 'border-zinc-900 bg-zinc-50' : 'border-zinc-200 hover:border-zinc-400');
      });
      panWrap.classList.toggle('hidden', selectedTax === 'NONE');
      updatePreview();
    });
  });

  [nameIn, addrIn, panIn].forEach((el) => el?.addEventListener('input', updatePreview));
  updatePreview();
})();
</script>
