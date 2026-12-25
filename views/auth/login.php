<h1 class="text-xl font-bold text-slate-900">Welcome back</h1>
<p class="text-sm text-slate-500 mt-1 mb-6">Sign in to your Inventory Lite workspace.</p>

<form method="POST" action="<?= url('/auth/login') ?>" class="space-y-4">
  <?= \App\Core\Csrf::field() ?>
  <div>
    <label class="label" for="email">Email Address</label>
    <input class="input" type="email" id="email" name="email" required placeholder="you@business.com.np" autofocus>
  </div>
  <div>
    <label class="label" for="password">Password</label>
    <input class="input" type="password" id="password" name="password" required placeholder="••••••••">
  </div>
  <button type="submit" class="btn btn-primary w-full py-2.5">Sign In</button>
</form>

<div class="relative my-5">
  <div class="absolute inset-0 flex items-center"><div class="w-full border-t border-slate-200"></div></div>
  <div class="relative flex justify-center text-xs"><span class="bg-white px-2 text-slate-400 uppercase">or</span></div>
</div>

<form method="POST" action="<?= url('/auth/demo-login') ?>">
  <?= \App\Core\Csrf::field() ?>
  <button type="submit" class="btn btn-secondary w-full py-2">
    <i data-lucide="sparkles" class="w-4 h-4 text-blue-600"></i>
    One-Click Demo Login (Himalayan Mart)
  </button>
</form>

<p class="mt-5 text-center text-sm text-slate-600">
  Don&rsquo;t have an account? <a href="<?= url('/auth/signup') ?>" class="text-zinc-900 font-semibold underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900">Create account</a>
</p>
