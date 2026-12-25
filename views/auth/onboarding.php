<?php
$plans = $plans ?? [];
$defaultPlanId = 0;
foreach ($plans as $pl) {
    if ($pl['slug'] === 'business') {
        $defaultPlanId = (int) $pl['id'];
        break;
    }
}
if ($defaultPlanId === 0 && !empty($plans)) {
    $defaultPlanId = (int) $plans[0]['id'];
}
?>
<!-- Step Progress (2 & 3 of 3) -->
<div class="flex items-center gap-2 text-xs font-medium mb-6">
  <span class="inline-flex items-center gap-1.5 text-emerald-700 font-semibold">
    <span class="w-5 h-5 rounded-full bg-emerald-600 text-white text-xs flex items-center justify-center">&#10003;</span>
    Account
  </span>
  <span class="flex-1 h-px bg-emerald-500"></span>
  <span id="progStep2" class="inline-flex items-center gap-1.5 text-zinc-950 font-semibold">
    <span id="progDot2" class="w-5 h-5 rounded-full bg-zinc-900 text-white text-xs flex items-center justify-center">2</span>
    Plan
  </span>
  <span id="progLine2" class="flex-1 h-px bg-zinc-200"></span>
  <span id="progStep3" class="inline-flex items-center gap-1.5 text-zinc-400">
    <span id="progDot3" class="w-5 h-5 rounded-full border border-zinc-300 text-xs flex items-center justify-center">3</span>
    Business
  </span>
</div>

<form method="POST" action="<?= url('/onboarding') ?>" id="onboardingForm">
  <?= \App\Core\Csrf::field() ?>
  <input type="hidden" name="billing_cycle" id="billingCycleInput" value="monthly">

  <!-- STEP 2: Choose Plans & Pricing FIRST -->
  <div id="stepPlan">
    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
      <div>
        <h1 class="text-2xl font-bold tracking-tight text-zinc-950">Choose your plan</h1>
        <p class="text-sm text-zinc-600 mt-0.5">Every plan starts with a <strong>14-day free trial</strong>.</p>
      </div>
      <div class="inline-flex border border-zinc-200 rounded-md p-0.5 bg-zinc-100 text-xs font-semibold">
        <button type="button" data-cycle="monthly" class="cycle-btn px-2.5 py-1 rounded bg-white text-zinc-950 shadow-sm">Monthly</button>
        <button type="button" data-cycle="yearly" class="cycle-btn px-2.5 py-1 rounded text-zinc-600">Yearly</button>
      </div>
    </div>

    <div class="space-y-2.5 mb-5">
      <?php foreach ($plans as $pl): ?>
        <?php
          $pid = (int) $pl['id'];
          $selected = $pid === $defaultPlanId;
          $isPop = $pl['slug'] === 'business';
        ?>
        <label class="plan-card block border rounded-md p-3.5 cursor-pointer transition-colors <?= $selected ? 'border-zinc-900 bg-zinc-50 ring-1 ring-zinc-900' : 'border-zinc-200 hover:border-zinc-400' ?>"
               data-plan-name="<?= e($pl['name']) ?>"
               data-monthly="<?= (float) $pl['price_monthly'] ?>"
               data-yearly="<?= (float) $pl['price_yearly'] ?>">
          <input type="radio" name="plan_id" value="<?= $pid ?>" <?= $selected ? 'checked' : '' ?> class="sr-only">
          <div class="flex items-start justify-between gap-3">
            <div>
              <div class="flex items-center gap-2">
                <span class="font-bold text-sm text-zinc-950"><?= e($pl['name']) ?></span>
                <?php if ($isPop): ?><span class="badge badge-slate">Recommended</span><?php endif; ?>
              </div>
              <p class="text-xs text-zinc-600 mt-0.5"><?= e($pl['description'] ?? '') ?></p>
              <div class="text-xs text-zinc-500 mt-1.5">
                <?= (int) $pl['max_users'] ?> users &middot; <?= number_format((int) $pl['max_products']) ?> products &middot; <?= (int) $pl['max_businesses'] ?> shop(s)
              </div>
            </div>
            <div class="text-right shrink-0">
              <div class="plan-price text-base font-bold text-zinc-950 tabular-nums">NPR <?= number_format((float) $pl['price_monthly'], 0) ?></div>
              <div class="plan-unit text-xs text-zinc-500">/ month</div>
            </div>
          </div>
        </label>
      <?php endforeach; ?>
    </div>

    <button type="button" id="toStep3Btn" class="btn btn-primary w-full py-2.5 text-[15px]">
      Continue to Business Setup &rarr;
    </button>
  </div>

  <!-- STEP 3: Business Setup -->
  <div id="stepBusiness" class="hidden space-y-4">
    <div class="flex items-center justify-between gap-2 pb-3 border-b border-zinc-200">
      <div>
        <h1 class="text-xl font-bold tracking-tight text-zinc-950">Set up your business</h1>
        <p class="text-xs text-zinc-600 mt-0.5">Selected plan: <strong id="chosenPlanSummary">Business</strong> (14-day free trial)</p>
      </div>
      <button type="button" id="backToPlanBtn" class="text-xs font-semibold text-zinc-700 underline underline-offset-2 hover:text-zinc-950">Change plan</button>
    </div>

    <div>
      <label class="label" for="obName">Business / Shop Name *</label>
      <input class="input" type="text" id="obName" name="name" required placeholder="e.g. Everest Kirana Store Pvt. Ltd.">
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

    <div>
      <label class="label">Tax Registration Type (Nepal)</label>
      <div class="grid grid-cols-3 gap-2.5">
        <?php
          foreach ([['NONE', 'Non-VAT', 'VAT OFF default'], ['PAN', 'PAN', 'PAN bills'], ['VAT', 'VAT (13%)', '13% VAT ON']] as $i => [$val, $lbl, $sub]):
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

    <div class="rounded-md border border-dashed border-zinc-300 bg-zinc-50 px-4 py-3 text-xs">
      <div class="text-zinc-500 uppercase font-semibold tracking-wider mb-1">Invoice Header Preview</div>
      <div class="font-bold text-sm text-zinc-950" id="prevObName">Your Business Name</div>
      <div class="text-zinc-600" id="prevObMeta">Address &amp; tax info will appear here</div>
    </div>

    <button type="submit" class="btn btn-primary w-full py-2.5 text-[15px]">
      Start 14-Day Free Trial &amp; Launch &rarr;
    </button>
  </div>
</form>

<script>
(() => {
  const stepPlan = document.getElementById('stepPlan');
  const stepBiz = document.getElementById('stepBusiness');
  const cycleInput = document.getElementById('billingCycleInput');
  const summaryEl = document.getElementById('chosenPlanSummary');
  let cycle = 'monthly';

  function refreshPrices() {
    document.querySelectorAll('.plan-card').forEach((card) => {
      const price = cycle === 'yearly' ? Number(card.dataset.yearly) : Number(card.dataset.monthly);
      card.querySelector('.plan-price').textContent = 'NPR ' + price.toLocaleString('en-US', { maximumFractionDigits: 0 });
      card.querySelector('.plan-unit').textContent = cycle === 'yearly' ? '/ year' : '/ month';
    });
  }

  function updateSummary() {
    const checked = document.querySelector('.plan-card input:checked');
    if (checked) {
      const card = checked.closest('.plan-card');
      const price = cycle === 'yearly' ? Number(card.dataset.yearly) : Number(card.dataset.monthly);
      summaryEl.textContent = `${card.dataset.planName} (NPR ${price.toLocaleString('en-US')}/${cycle === 'yearly' ? 'yr' : 'mo'})`;
    }
  }

  document.querySelectorAll('.cycle-btn').forEach((btn) => {
    btn.addEventListener('click', () => {
      cycle = btn.dataset.cycle;
      cycleInput.value = cycle;
      document.querySelectorAll('.cycle-btn').forEach((b) => {
        b.className = 'cycle-btn px-2.5 py-1 rounded ' + (b === btn ? 'bg-white text-zinc-950 shadow-sm' : 'text-zinc-600');
      });
      refreshPrices();
      updateSummary();
    });
  });

  document.querySelectorAll('.plan-card').forEach((card) => {
    card.addEventListener('click', () => {
      document.querySelectorAll('.plan-card').forEach((c) => {
        const active = c === card;
        c.className = 'plan-card block border rounded-md p-3.5 cursor-pointer transition-colors ' +
          (active ? 'border-zinc-900 bg-zinc-50 ring-1 ring-zinc-900' : 'border-zinc-200 hover:border-zinc-400');
      });
      card.querySelector('input[type="radio"]').checked = true;
      updateSummary();
    });
  });

  document.getElementById('toStep3Btn')?.addEventListener('click', () => {
    updateSummary();
    stepPlan.classList.add('hidden');
    stepBiz.classList.remove('hidden');
    document.getElementById('progDot2').className = 'w-5 h-5 rounded-full bg-emerald-600 text-white text-xs flex items-center justify-center';
    document.getElementById('progDot2').innerHTML = '&#10003;';
    document.getElementById('progStep2').className = 'inline-flex items-center gap-1.5 text-emerald-700 font-semibold';
    document.getElementById('progLine2').className = 'flex-1 h-px bg-emerald-500';
    document.getElementById('progStep3').className = 'inline-flex items-center gap-1.5 text-zinc-950 font-semibold';
    document.getElementById('progDot3').className = 'w-5 h-5 rounded-full bg-zinc-900 text-white text-xs flex items-center justify-center';
    document.getElementById('obName')?.focus();
  });

  document.getElementById('backToPlanBtn')?.addEventListener('click', () => {
    stepBiz.classList.add('hidden');
    stepPlan.classList.remove('hidden');
  });

  // Live invoice preview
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
    if (selectedTax !== 'NONE') parts.push(selectedTax + (panIn.value.trim() ? ': ' + panIn.value.trim() : ' Registered'));
    prevMeta.textContent = parts.length ? parts.join(' · ') : 'Address & tax info will appear here';
  }
  document.querySelectorAll('.tax-opt').forEach((lbl) => {
    lbl.addEventListener('click', () => {
      selectedTax = lbl.querySelector('input').value;
      document.querySelectorAll('.tax-opt').forEach((l) => {
        l.className = 'tax-opt border rounded-md p-2.5 cursor-pointer transition-colors ' +
          (l === lbl ? 'border-zinc-900 bg-zinc-50' : 'border-zinc-200 hover:border-zinc-400');
      });
      panWrap.classList.toggle('hidden', selectedTax === 'NONE');
      updatePreview();
    });
  });
  [nameIn, addrIn, panIn].forEach((el) => el?.addEventListener('input', updatePreview));
  updateSummary();
})();
</script>
