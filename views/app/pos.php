<?php
$biz = \App\Core\Auth::business();
$vatDefault = ($biz['tax_registration_type'] ?? 'NONE') === 'VAT';
$vatRate = (float) ($biz['vat_rate'] ?? 13.0);
$cur = $biz['currency'] ?? 'NPR';
?>
<div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
  <div>
    <h1 class="text-xl font-bold text-slate-900">POS Terminal</h1>
    <p class="text-xs text-slate-500">Click products to add to cart · Row-locked MySQL checkout · Instant Tax Invoice</p>
  </div>
  <a href="<?= url('/app/sales') ?>" class="btn btn-secondary btn-sm">View Sales History</a>
</div>

<div class="grid lg:grid-cols-12 gap-5 items-start">
  <!-- Product Picker -->
  <div class="lg:col-span-7 xl:col-span-8 space-y-3">
    <div class="card p-3 flex flex-col sm:flex-row gap-2.5">
      <div class="relative flex-1">
        <i data-lucide="search" class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2"></i>
        <input id="posSearch" type="text" class="input pl-9" placeholder="Search product name, SKU, or barcode..." autofocus>
      </div>
      <select id="posCategory" class="input sm:w-48">
        <option value="">All Categories</option>
        <?php foreach ($categories as $cat): ?>
          <option value="<?= (int) $cat['id'] ?>"><?= e($cat['name']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div id="posProductGrid" class="grid grid-cols-2 sm:grid-cols-3 xl:grid-cols-4 gap-3">
      <?php foreach ($products as $p): ?>
        <?php $out = (float) $p['stock_quantity'] <= 0; ?>
        <button type="button"
                class="pos-item card p-3 text-left transition-all <?= $out ? 'opacity-50 cursor-not-allowed' : 'hover:border-zinc-900 cursor-pointer' ?>"
                data-id="<?= (int) $p['id'] ?>"
                data-name="<?= e($p['name']) ?>"
                data-sku="<?= e($p['sku']) ?>"
                data-barcode="<?= e($p['barcode'] ?? '') ?>"
                data-category="<?= (int) ($p['category_id'] ?? 0) ?>"
                data-price="<?= (float) $p['selling_price'] ?>"
                data-stock="<?= (float) $p['stock_quantity'] ?>"
                data-unit="<?= e($p['unit']) ?>"
                <?= $out ? 'disabled' : '' ?>>
          <div class="flex items-start justify-between gap-1 mb-2">
            <span class="text-[11px] font-mono font-medium text-slate-600 truncate"><?= e($p['sku']) ?></span>
            <span class="badge <?= (float) $p['stock_quantity'] <= (float) $p['low_stock_threshold'] ? 'badge-red' : 'badge-green' ?>">
              <?= qty($p['stock_quantity']) ?> <?= e($p['unit']) ?>
            </span>
          </div>
          <div class="text-sm font-semibold text-slate-900 line-clamp-2 min-h-[2.5rem]"><?= e($p['name']) ?></div>
          <div class="mt-2 text-base font-bold text-zinc-950 tabular-nums"><?= e(money($p['selling_price'], $cur)) ?></div>
        </button>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Cart & Checkout -->
  <div class="lg:col-span-5 xl:col-span-4 card p-4 sticky top-[72px]">
    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
      <h2 class="font-bold text-slate-900 flex items-center gap-2">
        <i data-lucide="shopping-cart" class="w-4 h-4 text-blue-600"></i>
        Current Bill
      </h2>
      <button type="button" id="clearCartBtn" class="text-xs text-red-600 hover:underline font-medium">Clear</button>
    </div>

    <div class="mt-3">
      <label class="label">Customer (required for Udhaar)</label>
      <select id="posCustomer" class="input text-sm">
        <option value="">Walk-in / Cash Customer</option>
        <?php foreach ($customers as $c): ?>
          <option value="<?= (int) $c['id'] ?>">
            <?= e($c['name']) ?><?= (float) $c['total_due'] > 0 ? ' (Due: ' . e(money($c['total_due'], $cur)) . ')' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div id="cartItems" class="mt-3 max-h-60 overflow-y-auto divide-y divide-slate-100">
      <div class="py-8 text-center text-sm text-slate-400">Cart is empty. Click a product to start.</div>
    </div>

    <!-- Totals -->
    <div class="mt-3 pt-3 border-t border-slate-200 space-y-2 text-sm">
      <div class="flex justify-between text-slate-600">
        <span>Subtotal</span>
        <span id="sumSubtotal" class="font-medium">—</span>
      </div>
      <div class="flex items-center justify-between gap-2">
        <span class="text-slate-600">Discount</span>
        <div class="flex items-center gap-1.5 w-40">
          <select id="discountType" class="input py-1 px-1.5 text-xs w-14">
            <option value="fixed">Rs</option>
            <option value="percentage">%</option>
          </select>
          <input id="discountValue" type="number" min="0" step="0.01" value="0" class="input py-1 px-2 text-xs text-right">
        </div>
      </div>
      <div class="flex items-center justify-between">
        <label class="flex items-center gap-2 text-slate-600 cursor-pointer">
          <input id="vatToggle" type="checkbox" <?= $vatDefault ? 'checked' : '' ?> class="rounded border-slate-300 text-blue-600">
          <span>VAT (<?= $vatRate ?>%)</span>
        </label>
        <span id="sumVat" class="font-medium">—</span>
      </div>
      <div class="flex justify-between text-lg font-bold text-zinc-950 pt-2 border-t border-zinc-200 tabular-nums">
        <span>Grand Total</span>
        <span id="sumTotal" class="text-zinc-950 tabular-nums">Rs. 0.00</span>
      </div>
    </div>

    <!-- Payment -->
    <div class="mt-4 pt-3 border-t border-slate-100 space-y-3">
      <div>
        <label class="label">Payment Method</label>
        <select id="payMethod" class="input text-sm">
          <option value="cash">Cash</option>
          <option value="eSewa">eSewa</option>
          <option value="Khalti">Khalti</option>
          <option value="bank_transfer">Bank Transfer / Fonepay</option>
          <option value="card">Card</option>
          <option value="credit">Partial Udhaar / Credit</option>
          <option value="full_udhaar">Full Udhaar (Rs. 0 paid)</option>
        </select>
      </div>
      <div class="grid grid-cols-2 gap-2.5">
        <div>
          <label class="label">Paid Amount</label>
          <input id="paidAmount" type="number" min="0" step="0.01" class="input text-sm text-right" placeholder="Auto">
        </div>
        <div>
          <label class="label" id="balLabel">Change / Due</label>
          <div id="balDisplay" class="input bg-slate-50 text-sm text-right font-semibold text-slate-700">—</div>
        </div>
      </div>
      <div>
        <input id="saleNotes" type="text" class="input text-xs" placeholder="Optional note / reference number...">
      </div>
      <div id="posError" class="hidden text-xs text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2 font-medium"></div>
      <button type="button" id="checkoutBtn" class="btn btn-primary w-full py-3 text-base font-semibold shadow-sm" disabled>
        <i data-lucide="check-circle" class="w-4 h-4"></i>
        Complete Sale &amp; Issue Bill
      </button>
    </div>
  </div>
</div>

<script>
(() => {
  const VAT_RATE = <?= json_encode($vatRate) ?>;
  const CSRF = <?= json_encode(\App\Core\Csrf::token()) ?>;
  const CHECKOUT_URL = <?= json_encode(url('/app/sales/create')) ?>;
  const SALE_BASE = <?= json_encode(url('/app/invoices/')) ?>;

  let cart = [];
  let idemKey = 'pos-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);

  const fmt = (n) => 'Rs. ' + Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

  const searchEl = document.getElementById('posSearch');
  const catEl = document.getElementById('posCategory');
  const cartEl = document.getElementById('cartItems');
  const discTypeEl = document.getElementById('discountType');
  const discValEl = document.getElementById('discountValue');
  const vatEl = document.getElementById('vatToggle');
  const methodEl = document.getElementById('payMethod');
  const paidEl = document.getElementById('paidAmount');
  const checkoutBtn = document.getElementById('checkoutBtn');
  const errEl = document.getElementById('posError');

  function filterProducts() {
    const q = (searchEl.value || '').trim().toLowerCase();
    const cat = catEl.value;
    document.querySelectorAll('.pos-item').forEach((card) => {
      const matchQ = !q || card.dataset.name.toLowerCase().includes(q) || card.dataset.sku.toLowerCase().includes(q) || card.dataset.barcode.toLowerCase().includes(q);
      const matchCat = !cat || card.dataset.category === cat;
      card.style.display = (matchQ && matchCat) ? '' : 'none';
    });
  }
  searchEl.addEventListener('input', window.debounce ? window.debounce(filterProducts, 160) : filterProducts);
  catEl.addEventListener('change', filterProducts);

  document.querySelectorAll('.pos-item').forEach((card) => {
    card.addEventListener('click', () => {
      if (card.disabled) return;
      const id = Number(card.dataset.id);
      const stock = Number(card.dataset.stock);
      const existing = cart.find((x) => x.product_id === id);
      if (existing) {
        if (existing.quantity + 1 > stock) return showErr('Insufficient stock for ' + existing.name);
        existing.quantity += 1;
      } else {
        cart.push({
          product_id: id,
          name: card.dataset.name,
          unit_price: Number(card.dataset.price),
          stock,
          quantity: 1,
        });
      }
      errEl.classList.add('hidden');
      renderCart();
    });
  });

  function showErr(msg) {
    errEl.textContent = msg;
    errEl.classList.remove('hidden');
  }

  function calcTotals() {
    const subtotal = cart.reduce((s, x) => s + x.unit_price * x.quantity, 0);
    const dVal = Math.max(0, Number(discValEl.value || 0));
    const disc = discTypeEl.value === 'percentage' ? subtotal * Math.min(100, dVal) / 100 : Math.min(subtotal, dVal);
    const taxable = Math.max(0, subtotal - disc);
    const vat = vatEl.checked ? taxable * (VAT_RATE / 100) : 0;
    const total = taxable + vat;
    return { subtotal, disc, taxable, vat, total };
  }

  function updateSummary() {
    const { subtotal, vat, total } = calcTotals();
    const hasItems = cart.length > 0;
    document.getElementById('sumSubtotal').textContent = hasItems ? fmt(subtotal) : '—';
    document.getElementById('sumVat').textContent = hasItems && vat > 0 ? fmt(vat) : '—';
    document.getElementById('sumTotal').textContent = fmt(total);

    if (methodEl.value === 'full_udhaar') {
      paidEl.value = '0';
      paidEl.disabled = true;
    } else {
      paidEl.disabled = false;
    }

    const paidRaw = paidEl.value === '' ? (methodEl.value === 'credit' ? 0 : total) : Math.max(0, Number(paidEl.value));
    const balLabel = document.getElementById('balLabel');
    const balDisplay = document.getElementById('balDisplay');
    if (!hasItems) {
      balLabel.textContent = 'Change / Due';
      balDisplay.textContent = '—';
      balDisplay.className = 'input bg-slate-50 text-sm text-right font-semibold text-slate-700';
    } else if (paidRaw >= total) {
      balLabel.textContent = 'Change Return';
      balDisplay.textContent = fmt(paidRaw - total);
      balDisplay.className = 'input bg-green-50 text-sm text-right font-semibold text-green-700';
    } else {
      balLabel.textContent = 'Udhaar / Due';
      balDisplay.textContent = fmt(total - paidRaw);
      balDisplay.className = 'input bg-amber-50 text-sm text-right font-semibold text-amber-700';
    }
    checkoutBtn.disabled = cart.length === 0;
  }

  function renderCart() {
    if (cart.length === 0) {
      cartEl.innerHTML = '<div class="py-8 text-center text-sm text-slate-400">Cart is empty. Click a product to start.</div>';
      updateSummary();
      return;
    }
    cartEl.innerHTML = cart.map((item, idx) => `
      <div class="py-2.5 flex items-center gap-2">
        <div class="min-w-0 flex-1">
          <div class="text-xs font-semibold text-slate-800 truncate">${item.name.replace(/</g, '&lt;')}</div>
          <div class="text-[11px] text-slate-500">${fmt(item.unit_price)} each</div>
        </div>
        <div class="flex items-center gap-1">
          <button type="button" class="w-6 h-6 rounded border border-slate-200 text-slate-600 hover:bg-slate-100 text-xs font-bold" data-dec="${idx}">-</button>
          <span class="w-7 text-center text-xs font-semibold">${item.quantity}</span>
          <button type="button" class="w-6 h-6 rounded border border-slate-200 text-slate-600 hover:bg-slate-100 text-xs font-bold" data-inc="${idx}">+</button>
        </div>
        <div class="w-20 text-right text-xs font-bold text-slate-900">${fmt(item.unit_price * item.quantity)}</div>
        <button type="button" class="text-slate-400 hover:text-red-600 text-sm px-1" data-rm="${idx}">&times;</button>
      </div>
    `).join('');

    cartEl.querySelectorAll('[data-dec]').forEach((b) => b.addEventListener('click', () => {
      const i = Number(b.dataset.dec);
      if (cart[i].quantity > 1) cart[i].quantity--; else cart.splice(i, 1);
      renderCart();
    }));
    cartEl.querySelectorAll('[data-inc]').forEach((b) => b.addEventListener('click', () => {
      const i = Number(b.dataset.inc);
      if (cart[i].quantity + 1 <= cart[i].stock) cart[i].quantity++;
      renderCart();
    }));
    cartEl.querySelectorAll('[data-rm]').forEach((b) => b.addEventListener('click', () => {
      cart.splice(Number(b.dataset.rm), 1);
      renderCart();
    }));
    updateSummary();
  }

  [discTypeEl, discValEl, vatEl, methodEl, paidEl].forEach((el) => el.addEventListener('input', updateSummary));
  [discTypeEl, vatEl, methodEl].forEach((el) => el.addEventListener('change', updateSummary));

  document.getElementById('clearCartBtn').addEventListener('click', () => {
    cart = [];
    paidEl.value = '';
    errEl.classList.add('hidden');
    renderCart();
  });

  checkoutBtn.addEventListener('click', async () => {
    errEl.classList.add('hidden');
    checkoutBtn.disabled = true;
    checkoutBtn.textContent = 'Processing...';
    try {
      const payload = {
        _csrf: CSRF,
        idempotency_key: idemKey,
        customer_id: document.getElementById('posCustomer').value || null,
        discount_type: discTypeEl.value,
        discount_value: Number(discValEl.value || 0),
        vat_enabled: vatEl.checked,
        payment_method: methodEl.value,
        paid_amount: methodEl.value === 'full_udhaar' ? 0 : (paidEl.value === '' ? null : Number(paidEl.value)),
        notes: document.getElementById('saleNotes').value,
        items: cart.map((c) => ({ product_id: c.product_id, quantity: c.quantity, unit_price: c.unit_price })),
      };
      const res = await fetch(CHECKOUT_URL, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': CSRF },
        body: JSON.stringify(payload),
      });
      const data = await res.json();
      if (!res.ok || data.error) {
        throw new Error(data.error || 'Checkout failed.');
      }
      window.location.href = SALE_BASE + data.invoice_id + '?new=1';
    } catch (e) {
      showErr(e.message || 'Could not complete sale.');
      checkoutBtn.disabled = false;
      checkoutBtn.innerHTML = '<i data-lucide="check-circle" class="w-4 h-4"></i> Complete Sale &amp; Issue Bill';
      if (window.lucide) lucide.createIcons();
    }
  });
})();
</script>
