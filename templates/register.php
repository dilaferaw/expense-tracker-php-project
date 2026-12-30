<div class="bt-card p-7 sm:p-8">
  <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Create your account</h1>
  <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">Start tracking income and expenses in Birr.</p>

  <?php if (!empty($errors)): ?>
    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-800">
      <ul class="list-disc space-y-1 pl-4">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('/register')) ?>" class="mt-6 space-y-4" novalidate>
    <?= csrf_field() ?>
    <div>
      <label class="bt-label" for="name">Full name</label>
      <input class="bt-input" type="text" id="name" name="name" value="<?= e($name) ?>" placeholder="Abebe Kebede" autocomplete="name" maxlength="80" required autofocus>
    </div>
    <div>
      <label class="bt-label" for="email">Email</label>
      <input class="bt-input" type="email" id="email" name="email" value="<?= e($email) ?>" placeholder="you@example.com" autocomplete="username" required>
    </div>
    <div>
      <label class="bt-label" for="password">Password</label>
      <input class="bt-input" type="password" id="password" name="password" placeholder="At least 8 characters" autocomplete="new-password" minlength="8" required>
    </div>
    <div>
      <label class="bt-label" for="password_confirm">Confirm password</label>
      <input class="bt-input" type="password" id="password_confirm" name="password_confirm" placeholder="Repeat your password" autocomplete="new-password" minlength="8" required>
    </div>
    <button class="bt-btn bt-btn-primary w-full" type="submit">Create account</button>
  </form>

  <p class="mt-6 text-center text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">
    Already have an account? <a class="font-semibold text-brand-700 dark:text-brand-300 hover:underline" href="<?= e(url('/login')) ?>">Sign in</a>
  </p>
</div>
