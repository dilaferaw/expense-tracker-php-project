<div class="mb-6">
  <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Profile</h1>
  <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">Update your name or change your password.</p>
</div>

<div class="bt-card max-w-2xl p-6 sm:p-7">
  <?php if (!empty($errors)): ?>
    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-800">
      <ul class="list-disc space-y-1 pl-4">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e(url('/profile')) ?>" class="space-y-5" novalidate>
    <?= csrf_field() ?>
    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
      <div>
        <label class="bt-label" for="name">Full name</label>
        <input class="bt-input" id="name" name="name" value="<?= e($user['name']) ?>" maxlength="80" required>
      </div>
      <div>
        <label class="bt-label" for="email">Email</label>
        <input class="bt-input bg-slate-50 dark:bg-slate-900 text-slate-500 dark:text-slate-400 dark:text-slate-500" id="email" type="email" value="<?= e($user['email']) ?>" disabled>
      </div>
    </div>

    <div class="rounded-xl border border-slate-100 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 dark:bg-slate-800/60 p-4">
      <h2 class="text-sm font-bold text-slate-800 dark:text-slate-200">Change password</h2>
      <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500">Leave these fields empty to keep your current password.</p>
      <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-3">
        <div>
          <label class="bt-label" for="current_password">Current password</label>
          <input class="bt-input" type="password" id="current_password" name="current_password" autocomplete="current-password">
        </div>
        <div>
          <label class="bt-label" for="new_password">New password</label>
          <input class="bt-input" type="password" id="new_password" name="new_password" autocomplete="new-password" minlength="8">
        </div>
        <div>
          <label class="bt-label" for="new_password_confirm">Confirm new</label>
          <input class="bt-input" type="password" id="new_password_confirm" name="new_password_confirm" autocomplete="new-password" minlength="8">
        </div>
      </div>
    </div>

    <div class="flex justify-end">
      <button class="bt-btn bt-btn-primary" type="submit">Save changes</button>
    </div>
  </form>
</div>
