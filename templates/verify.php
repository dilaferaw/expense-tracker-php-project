<div class="bt-card p-7 sm:p-8">
  <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Verify your email</h1>
  <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">We sent a 6-digit code to <strong><?= e($email) ?></strong>. Enter it below.</p>

  <?php if (!empty($errors['form'])): ?>
    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-800"><?= e($errors['form']) ?></div>
  <?php endif; ?>
  <?php if (!empty($errors['code'])): ?>
    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-800"><?= e($errors['code']) ?></div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('/verify')) ?>" class="mt-6 space-y-4" novalidate>
    <?= csrf_field() ?>
    <div>
      <label class="bt-label" for="code">Code</label>
      <input class="bt-input text-center font-mono text-xl tracking-widest" type="text" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" value="<?= e($code) ?>" placeholder="000000" autocomplete="one-time-code" required autofocus>
    </div>
    <button class="bt-btn bt-btn-primary w-full" type="submit">Verify</button>
  </form>

  <div class="mt-6 flex flex-col items-center gap-2 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">
    <form method="post" action="<?= e(url('/verify/resend')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="font-semibold text-brand-700 dark:text-brand-300 hover:underline">Resend code</button>
    </form>
    <a class="font-semibold text-brand-700 dark:text-brand-300 hover:underline" href="<?= e(url('/register')) ?>">Use a different email</a>
  </div>
</div>
