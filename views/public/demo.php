<div class="max-w-3xl mx-auto px-4 py-16 text-center">
  <span class="badge badge-blue mb-4">Pre-Loaded Nepal Demo Store</span>
  <h1 class="text-3xl md:text-4xl font-extrabold text-slate-900">Explore Himalayan Mart Pvt. Ltd.</h1>
  <p class="mt-4 text-slate-600 text-lg">
    Jump straight into the live PHP + MySQL workspace pre-populated with Nepali groceries, Udhaar customers, VAT invoices, suppliers, purchases, expenses, and FY 2083/84 audit data.
  </p>

  <div class="card p-6 mt-8 text-left max-w-md mx-auto">
    <div class="text-xs font-semibold text-slate-500 uppercase tracking-wider mb-3">Demo Credentials</div>
    <div class="space-y-2 text-sm font-mono bg-slate-50 p-3.5 rounded-lg border border-slate-200">
      <div><span class="text-slate-500">Email:</span> <strong>demo@inventorylite.app</strong></div>
      <div><span class="text-slate-500">Password:</span> <strong>demo1234</strong></div>
    </div>
    <form method="POST" action="<?= url('/auth/demo-login') ?>" class="mt-5">
      <?= \App\Core\Csrf::field() ?>
      <button type="submit" class="btn btn-primary w-full py-2.5 text-base">
        <i data-lucide="log-in" class="w-4 h-4"></i>
        Enter Demo Workspace (One Click)
      </button>
    </form>
    <p class="mt-3 text-center text-xs text-slate-500">
      Or <a href="<?= url('/auth/signup') ?>" class="text-zinc-900 font-medium underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900">create your own free business account</a>.
    </p>
  </div>
</div>
