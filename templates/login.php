<div class="bt-card p-7 sm:p-8">
  <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Welcome back</h1>
  <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">Sign in to track your money in Birr.</p>

  <?php if (!empty($errors['form'])): ?>
    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-800"><?= e($errors['form']) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('/login')) ?>" class="mt-6 space-y-4" novalidate>
    <?= csrf_field() ?>
    <div>
      <label class="bt-label" for="email">Email</label>
      <input class="bt-input" type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" autocomplete="username" required autofocus>
    </div>
    <div>
      <label class="bt-label" for="password">Password</label>
      <input class="bt-input" type="password" id="password" name="password" placeholder="••••••••" autocomplete="current-password" required>
    </div>
    <button class="bt-btn bt-btn-primary w-full" type="submit">Sign in</button>
  </form>
  <p class="mt-3 text-center text-sm">
    <a class="font-semibold text-brand-700 dark:text-brand-300 hover:underline" href="<?= e(url('/forgot')) ?>">Forgot your password?</a>
  </p>

  <p class="mt-6 text-center text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">
    New here? <a class="font-semibold text-brand-700 dark:text-brand-300 hover:underline" href="<?= e(url('/register')) ?>">Create an account</a>
  </p>
</div>
<div class="mt-4 rounded-xl border border-brand-200 dark:border-brand-700 bg-brand-50 dark:bg-brand-900/30 px-4 py-3 text-center text-xs text-brand-800 dark:text-brand-300">
  Demo account: <strong>demo@example.com</strong> / <strong>demo1234</strong>
</div>
