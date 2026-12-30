<div class="bt-card p-7 text-center sm:p-8">
  <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-2xl bg-brand-50 text-brand-600">
    <i data-lucide="shield-check" class="h-6 w-6"></i>
  </div>
  <h1 class="mt-4 text-2xl font-extrabold tracking-tight text-slate-900">Check your email</h1>
  <p class="mt-1 text-sm text-slate-500">We sent a 6-digit code to <strong class="text-slate-700"><?= e($email) ?></strong>. It is valid for 10 minutes.</p>

  <?php if (!empty($errors['form'])): ?>
    <div class="mt-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800"><?= e($errors['form']) ?></div>
  <?php endif; ?>

  <?php if (!empty($devCode)): ?>
    <div class="mt-4 rounded-xl border border-brand-200 bg-brand-50 px-4 py-3 text-sm text-brand-800">
      Email sending is not set up on this computer.<br>
      Your code is <strong class="tracking-[0.2em]"><?= e($devCode) ?></strong>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('/verify')) ?>" class="mt-6 space-y-4" novalidate>
    <?= csrf_field() ?>
    <div>
      <label class="bt-label text-center" for="code">Verification code</label>
      <input class="bt-input otp-input" type="text" id="code" name="code" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="······" autocomplete="one-time-code" required autofocus>
      <?php if (!empty($errors['code'])): ?><p class="mt-1.5 text-left text-xs text-red-600"><?= e($errors['code']) ?></p><?php endif; ?>
    </div>
    <button class="bt-btn bt-btn-primary w-full" type="submit">Verify and sign in</button>
  </form>

  <form method="post" action="<?= e(url('/verify/resend')) ?>" class="mt-4">
    <?= csrf_field() ?>
    <button type="submit" class="text-sm font-semibold text-brand-700 hover:underline">Send a new code</button>
  </form>
  <p class="mt-4 text-sm text-slate-500"><a class="hover:underline" href="<?= e(url('/login')) ?>">Use another account</a></p>
</div>
