<div class="bt-card p-8 text-center">
  <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 dark:bg-slate-700">
    <i data-lucide="alert-triangle" class="h-6 w-6 text-slate-500 dark:text-slate-400 dark:text-slate-500"></i>
  </div>
  <h1 class="mt-4 text-xl font-bold text-slate-900 dark:text-slate-100"><?= e($title ?? 'Something went wrong') ?></h1>
  <p class="mt-2 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500"><?= e($message ?? '') ?></p>
  <a href="<?= e(url('/dashboard')) ?>" class="bt-btn bt-btn-primary mt-6">Go to dashboard</a>
</div>
