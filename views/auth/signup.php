<h1 class="text-xl font-bold text-slate-900">Create your account</h1>
<p class="text-sm text-slate-500 mt-1 mb-6">Start managing stock, POS sales &amp; Udhaar in minutes.</p>

<form method="POST" action="<?= url('/auth/signup') ?>" class="space-y-4">
  <?= \App\Core\Csrf::field() ?>
  <div>
    <label class="label" for="name">Full Name</label>
    <input class="input" type="text" id="name" name="name" required placeholder="Aarav Shrestha">
  </div>
  <div>
    <label class="label" for="email">Email Address</label>
    <input class="input" type="email" id="email" name="email" required placeholder="owner@shop.com.np">
  </div>
  <div>
    <label class="label" for="phone">Phone Number (optional)</label>
    <input class="input" type="text" id="phone" name="phone" placeholder="98XXXXXXXX">
  </div>
  <div>
    <label class="label" for="password">Password</label>
    <input class="input" type="password" id="password" name="password" required minlength="6" placeholder="At least 6 characters">
  </div>
  <button type="submit" class="btn btn-primary w-full py-2.5">Create Free Account</button>
</form>

<p class="mt-5 text-center text-sm text-slate-600">
  Already have an account? <a href="<?= url('/auth/login') ?>" class="text-zinc-900 font-semibold underline underline-offset-2 decoration-zinc-300 hover:decoration-zinc-900">Sign in</a>
</p>
