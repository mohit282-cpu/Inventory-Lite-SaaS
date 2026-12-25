<!-- Step Progress (1 of 3) -->
<div class="flex items-center gap-2 text-xs font-medium mb-6">
  <span class="inline-flex items-center gap-1.5 text-zinc-950 font-semibold">
    <span class="w-5 h-5 rounded-full bg-zinc-900 text-white text-xs flex items-center justify-center">1</span>
    Account
  </span>
  <span class="flex-1 h-px bg-zinc-200"></span>
  <span class="inline-flex items-center gap-1.5 text-zinc-400">
    <span class="w-5 h-5 rounded-full border border-zinc-300 text-xs flex items-center justify-center">2</span>
    Plan
  </span>
  <span class="flex-1 h-px bg-zinc-200"></span>
  <span class="inline-flex items-center gap-1.5 text-zinc-400">
    <span class="w-5 h-5 rounded-full border border-zinc-300 text-xs flex items-center justify-center">3</span>
    Business
  </span>
</div>

<h1 class="text-2xl font-bold tracking-tight text-zinc-950">Create your account</h1>
<p class="text-sm text-zinc-600 mt-1 mb-6">Takes less than a minute. No credit card required.</p>

<form method="POST" action="<?= url('/auth/signup') ?>" class="space-y-4">
  <?= \App\Core\Csrf::field() ?>
  <div>
    <label class="label" for="name">Full Name *</label>
    <input class="input" type="text" id="name" name="name" required placeholder="e.g. Aarav Shrestha" autofocus>
  </div>
  <div class="grid sm:grid-cols-2 gap-3.5">
    <div>
      <label class="label" for="email">Work Email *</label>
      <input class="input" type="email" id="email" name="email" required placeholder="you@shop.com.np">
    </div>
    <div>
      <label class="label" for="phone">Phone (optional)</label>
      <input class="input" type="text" id="phone" name="phone" placeholder="98XXXXXXXX">
    </div>
  </div>
  <div>
    <label class="label" for="password">Password *</label>
    <div class="relative">
      <input class="input pr-16" type="password" id="password" name="password" required minlength="6" placeholder="At least 6 characters">
      <button type="button" id="togglePw" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-xs font-medium text-zinc-600 hover:text-zinc-950">Show</button>
    </div>
    <div class="mt-2 h-1 w-full bg-zinc-100 rounded overflow-hidden">
      <div id="pwBar" class="h-full w-0 bg-zinc-400 transition-all duration-200"></div>
    </div>
    <div id="pwHint" class="text-xs text-zinc-500 mt-1">Use 6+ characters with a mix of letters and numbers.</div>
  </div>
  <button type="submit" class="btn btn-primary w-full py-2.5 mt-1">
    Continue to Business Setup &rarr;
  </button>
</form>

<p class="mt-6 text-center text-sm text-zinc-600">
  Already have an account? <a href="<?= url('/auth/login') ?>" class="text-zinc-950 font-semibold underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-950">Sign in</a>
</p>

<script>
(() => {
  const pw = document.getElementById('password');
  const toggle = document.getElementById('togglePw');
  const bar = document.getElementById('pwBar');
  const hint = document.getElementById('pwHint');
  toggle?.addEventListener('click', () => {
    const isPw = pw.type === 'password';
    pw.type = isPw ? 'text' : 'password';
    toggle.textContent = isPw ? 'Hide' : 'Show';
  });
  pw?.addEventListener('input', () => {
    const v = pw.value;
    let score = 0;
    if (v.length >= 6) score++;
    if (v.length >= 10) score++;
    if (/[A-Z]/.test(v) && /[0-9]/.test(v)) score++;
    if (/[^A-Za-z0-9]/.test(v)) score++;
    const states = [
      ['0%', 'bg-zinc-300', 'Use 6+ characters with a mix of letters and numbers.'],
      ['30%', 'bg-red-500', 'Weak — add more characters or numbers.'],
      ['55%', 'bg-amber-500', 'Fair — add uppercase or a symbol for stronger security.'],
      ['80%', 'bg-emerald-500', 'Good password.'],
      ['100%', 'bg-emerald-600', 'Strong password.'],
    ];
    const [w, cls, msg] = states[score];
    bar.style.width = w;
    bar.className = 'h-full transition-all duration-200 ' + cls;
    hint.textContent = msg;
  });
})();
</script>
