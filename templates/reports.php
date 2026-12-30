<?php
$count = count($rows);
?>
<div class="mb-6">
  <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Reports</h1>
  <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">See where your money comes from and where it goes.</p>
</div>

<form method="get" action="<?= e(url('/reports')) ?>" class="bt-card mb-6 p-5">
  <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
    <?php foreach ([['id' => 'from', 'name' => 'from', 'label' => 'From', 'value' => $from], ['id' => 'to', 'name' => 'to', 'label' => 'To', 'value' => $to]] as $cal): ?>
      <?php
      $calId = $cal['id'];
      $calName = $cal['name'];
      $calLabel = $cal['label'];
      $calValue = $cal['value'];
      include BT_ROOT . '/templates/partials/bt_calendar.php';
      ?>
    <?php endforeach; ?>

    <?php
    $selId = 'holding_id';
    $selName = 'holding_id';
    $selLabel = 'Holding';
    $selOptions = $holdingOptions;
    $selValue = (string)$holdingId;
    include BT_ROOT . '/templates/partials/bt_select.php';
    ?>

    <?php
    $selId = 'category_id';
    $selName = 'category_id';
    $selLabel = 'Category';
    $selOptions = $categoryOptions;
    $selValue = (string)$categoryId;
    include BT_ROOT . '/templates/partials/bt_select.php';
    ?>
  </div>
  <div class="mt-4 flex flex-wrap items-center gap-2">
    <button type="submit" class="bt-btn bt-btn-primary"><i data-lucide="filter" class="h-4 w-4"></i> Apply filters</button>
    <a href="<?= e(url('/reports')) ?>" class="bt-btn bt-btn-secondary">Reset</a>
    <span class="ml-auto text-xs text-slate-400 dark:text-slate-500">Showing <?= (int)$count ?> transaction<?= $count === 1 ? '' : 's' ?></span>
  </div>
</form>

<div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
  <div class="bt-card p-5">
    <div class="flex items-center justify-between">
      <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Income</p>
      <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 dark:bg-emerald-900/30 text-emerald-600"><i data-lucide="trending-up" class="h-[18px] w-[18px]"></i></span>
    </div>
    <p class="mt-3 text-2xl font-extrabold tracking-tight text-emerald-600">+ <?= e(money($income)) ?></p>
    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400"><?= e($from) ?> to <?= e($to) ?></p>
  </div>
  <div class="bt-card p-5">
    <div class="flex items-center justify-between">
      <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Expenses</p>
      <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 dark:bg-rose-900/30 text-rose-600"><i data-lucide="trending-down" class="h-[18px] w-[18px]"></i></span>
    </div>
    <p class="mt-3 text-2xl font-extrabold tracking-tight text-rose-600">− <?= e(money($expense)) ?></p>
    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400"><?= e($from) ?> to <?= e($to) ?></p>
  </div>
  <div class="bt-card p-5">
    <div class="flex items-center justify-between">
      <p class="text-sm font-medium text-slate-500 dark:text-slate-400">Net</p>
      <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-brand-50 dark:bg-brand-900/30 text-brand-600"><i data-lucide="scale" class="h-[18px] w-[18px]"></i></span>
    </div>
    <p class="mt-3 text-2xl font-extrabold tracking-tight <?= $net < 0 ? 'text-rose-600' : 'text-slate-900 dark:text-slate-100' ?>"><?= e(money($net)) ?></p>
    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">Income minus expenses</p>
  </div>
</div>

<div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-5">
  <section class="bt-card p-5 lg:col-span-2">
    <h2 class="mb-4 text-base font-bold text-slate-900 dark:text-slate-100">By category</h2>
    <?php if (!$byCategory): ?>
      <p class="text-sm text-slate-500 dark:text-slate-400">No data for these filters.</p>
    <?php else: ?>
      <ul class="space-y-4">
        <?php foreach ($byCategory as $c): ?>
          <?php
          $base = $c['type'] === 'income' ? $income : $expense;
          $pct = $base > 0 ? (int)round(($c['total'] / $base) * 100) : 0;
          $pct = max(3, min(100, $pct));
          ?>
          <li>
            <div class="flex items-center justify-between gap-3 text-sm">
              <span class="flex min-w-0 items-center gap-2">
                <span class="bt-badge <?= $c['type'] === 'income' ? 'bt-badge-income' : 'bt-badge-expense' ?>"><?= e($c['type'] === 'income' ? 'In' : 'Out') ?></span>
                <span class="truncate font-semibold text-slate-800 dark:text-slate-200"><?= e($c['name']) ?></span>
                <span class="text-xs text-slate-400 dark:text-slate-500"><?= (int)$c['count'] ?>×</span>
              </span>
              <span class="shrink-0 font-bold text-slate-900 dark:text-slate-100"><?= e(money($c['total'])) ?></span>
            </div>
            <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-700">
              <div class="h-full rounded-full <?= $c['type'] === 'income' ? 'bg-emerald-500' : 'bg-rose-500' ?>" style="width: <?= (int)$pct ?>%"></div>
            </div>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </section>

  <section class="bt-card overflow-hidden lg:col-span-3">
    <div class="border-b border-slate-100 dark:border-slate-700 px-5 py-4">
      <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Transactions in range</h2>
    </div>
    <?php if (!$rows): ?>
      <div class="p-8 text-center text-sm text-slate-500 dark:text-slate-400">No transactions match these filters.</div>
    <?php else: ?>
      <div class="max-h-[28rem] overflow-auto">
        <table class="bt-table">
          <thead>
            <tr><th>Date</th><th>Category</th><th>Holding</th><th class="text-right">Amount</th></tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $r): $isIncome = $r['type'] === 'income'; ?>
              <tr>
                <td class="whitespace-nowrap text-slate-500 dark:text-slate-400"><?= e(fmt_date($r['occurred_at'])) ?></td>
                <td class="font-semibold text-slate-800 dark:text-slate-200"><?= e($r['category_name'] ?? 'Uncategorized') ?></td>
                <td class="whitespace-nowrap text-slate-600 dark:text-slate-400"><?= e($r['holding_name'] ?? '—') ?></td>
                <td class="whitespace-nowrap text-right font-bold <?= $isIncome ? 'text-emerald-600' : 'text-rose-600' ?>"><?= $isIncome ? '+' : '−' ?> <?= e(money($r['amount'])) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>
</div>
