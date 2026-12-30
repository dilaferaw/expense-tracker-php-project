<?php
$nameParts = preg_split('/\s+/', trim((string)$user['name'])) ?: [];
$firstName = (string)($nameParts[0] ?? 'there');
if ($firstName === '') {
    $firstName = 'there';
}
$monthLabel = date('F Y');
?>
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
  <div>
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Hello, <?= e($firstName) ?></h1>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">Here is your money overview for <?= e($monthLabel) ?>.</p>
  </div>
  <div class="flex flex-wrap gap-2">
    <a href="<?= e(url('/transactions/new')) ?>" class="bt-btn bt-btn-primary"><i data-lucide="plus" class="h-4 w-4"></i> Add transaction</a>
    <a href="<?= e(url('/transfers')) ?>" class="bt-btn bt-btn-secondary"><i data-lucide="repeat" class="h-4 w-4"></i> Transfer</a>
  </div>
</div>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
  <div class="bt-card p-5">
    <div class="flex items-center justify-between">
      <p class="text-sm font-medium text-slate-500 dark:text-slate-400 dark:text-slate-500">Total balance</p>
      <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 dark:bg-brand-900/30 text-brand-600"><i data-lucide="wallet" class="h-[18px] w-[18px]"></i></span>
    </div>
    <p class="mt-3 text-2xl font-extrabold tracking-tight <?= $total < 0 ? 'text-rose-600' : 'text-slate-900 dark:text-slate-100' ?>"><?= e(money($total)) ?></p>
    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500">Across <?= count($holdings) ?> <?= count($holdings) === 1 ? 'holding' : 'holdings' ?></p>
  </div>
  <div class="bt-card p-5">
    <div class="flex items-center justify-between">
      <p class="text-sm font-medium text-slate-500 dark:text-slate-400 dark:text-slate-500">Income · <?= e($monthLabel) ?></p>
      <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600"><i data-lucide="trending-up" class="h-[18px] w-[18px]"></i></span>
    </div>
    <p class="mt-3 text-2xl font-extrabold tracking-tight text-emerald-600">+ <?= e(money($month['income'])) ?></p>
    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500">Money that came in this month</p>
  </div>
  <div class="bt-card p-5">
    <div class="flex items-center justify-between">
      <p class="text-sm font-medium text-slate-500 dark:text-slate-400 dark:text-slate-500">Expenses · <?= e($monthLabel) ?></p>
      <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 dark:bg-rose-900/30 text-rose-600"><i data-lucide="trending-down" class="h-[18px] w-[18px]"></i></span>
    </div>
    <p class="mt-3 text-2xl font-extrabold tracking-tight text-rose-600">− <?= e(money($month['expense'])) ?></p>
    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500">Money that went out this month</p>
  </div>
</div>

<div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-5">
  <section class="bt-card p-5 lg:col-span-2">
    <div class="mb-4 flex items-center justify-between">
      <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Your holdings</h2>
      <a href="<?= e(url('/holdings')) ?>" class="text-xs font-semibold text-brand-700 dark:text-brand-300 hover:underline">Manage</a>
    </div>
    <?php if (!$holdings): ?>
      <p class="text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">No holdings yet. <a class="font-semibold text-brand-700 dark:text-brand-300 hover:underline" href="<?= e(url('/holdings')) ?>">Add one</a> to start.</p>
    <?php else: ?>
      <ul class="space-y-3">
        <?php foreach ($holdings as $h): ?>
          <li class="flex items-center justify-between gap-3 rounded-xl border border-slate-100 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/60 dark:bg-slate-800/60 px-3 py-2.5">
            <div class="min-w-0">
              <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-200"><?= e($h['name']) ?></p>
              <p class="text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500"><?= e(holding_type_label((string)$h['type'])) ?></p>
            </div>
            <p class="shrink-0 text-sm font-bold <?= (float)$h['balance'] < 0 ? 'text-rose-600' : 'text-slate-900 dark:text-slate-100' ?>"><?= e(money($h['balance'])) ?></p>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="bt-card p-5 lg:col-span-3">
    <div class="mb-4 flex items-center justify-between">
      <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Recent transactions</h2>
      <a href="<?= e(url('/transactions')) ?>" class="text-xs font-semibold text-brand-700 dark:text-brand-300 hover:underline">View all</a>
    </div>
    <?php if (!$recent): ?>
      <p class="text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">No transactions yet. <a class="font-semibold text-brand-700 dark:text-brand-300 hover:underline" href="<?= e(url('/transactions/new')) ?>">Add the first one</a>.</p>
    <?php else: ?>
      <ul class="divide-y divide-slate-100 dark:divide-slate-700">
        <?php foreach ($recent as $t): $isIncome = $t['type'] === 'income'; $isExpense = $t['type'] === 'expense'; ?>
          <li class="flex items-center gap-3 py-3">
            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl <?= $isIncome ? 'bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600' : ($isExpense ? 'bg-rose-50 dark:bg-rose-900/30 text-rose-600' : 'bg-sky-50 dark:bg-sky-900/30 text-sky-600') ?>">
              <i data-lucide="<?= $isIncome ? 'arrow-down-left' : ($isExpense ? 'arrow-up-right' : 'repeat') ?>" class="h-4 w-4"></i>
            </span>
            <div class="min-w-0 flex-1">
              <p class="truncate text-sm font-semibold text-slate-800 dark:text-slate-200">
                <?php if ($t['type'] === 'transfer'): ?>
                  <?= e($t['holding_name'] ?? '—') ?> → <?= e($t['to_holding_name'] ?? '—') ?>
                <?php else: ?>
                  <?= e($t['category_name'] ?? 'Uncategorized') ?>
                <?php endif; ?>
              </p>
              <p class="truncate text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500"><?= e(fmt_date($t['occurred_at'])) ?><?= $t['note'] !== '' ? ' · ' . e($t['note']) : '' ?></p>
            </div>
            <p class="shrink-0 text-sm font-bold <?= $isIncome ? 'text-emerald-600' : ($isExpense ? 'text-rose-600' : 'text-slate-700 dark:text-slate-300') ?>">
              <?= $isIncome ? '+' : ($isExpense ? '−' : '') ?> <?= e(money($t['amount'])) ?>
            </p>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>
</div>
