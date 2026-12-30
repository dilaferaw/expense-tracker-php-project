<div class="bt-card p-7 sm:p-8">
  <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Forgot your password?</h1>
  <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">Enter your email and we will send you a code to sign in. Then you can reset your password in your profile.</p>

  <?php if (!empty($errors['form'])): ?>
    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-800"><?= e($errors['form']) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('/forgot')) ?>" class="mt-6 space-y-4" novalidate>
    <?= csrf_field() ?>
    <div>
      <label class="bt-label" for="email">Email</label>
      <input class="bt-input" type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" autocomplete="username" required autofocus>
    </div>
    <button class="bt-btn bt-btn-primary w-full" type="submit">Send code</button>
  </form>

  <p class="mt-6 text-center text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">
    Remembered it? <a class="font-semibold text-brand-700 dark:text-brand-300 hover:underline" href="<?= e(url('/login')) ?>">Back to sign in</a>
  </p>
</div>
