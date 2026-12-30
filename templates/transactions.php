<?php
$count = count($transactions);
?>
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
  <div>
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Transactions</h1>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">Every income, expense and transfer you recorded.</p>
  </div>
  <a href="<?= e(url('/transactions/new')) ?>" class="bt-btn bt-btn-primary"><i data-lucide="plus" class="h-4 w-4"></i> New transaction</a>
</div>

<form method="get" action="<?= e(url('/transactions')) ?>" class="bt-card mb-6 p-5">
  <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
    <?php
    $selOpts = [];
    foreach ($holdings as $h) {
      $selOpts[] = ['value' => (int)$h['id'], 'label' => $h['name']];
    }
    $selId = 'holding_id';
    $selName = 'holding_id';
    $selLabel = 'Holding';
    $selOptions = $selOpts;
    $selValue = (string)($holdingId ?? '');
    $selPlaceholder = 'All holdings';
    include BT_ROOT . '/templates/partials/bt_select.php';
    ?>

    <?php
    $selOpts = [];
    foreach ($categories as $c) {
      $selOpts[] = ['value' => (int)$c['id'], 'label' => $c['name'] . ' (' . ucfirst($c['kind']) . ')'];
    }
    $selId = 'category_id';
    $selName = 'category_id';
    $selLabel = 'Category';
    $selOptions = $selOpts;
    $selValue = (string)($categoryId ?? '');
    $selPlaceholder = 'All categories';
    include BT_ROOT . '/templates/partials/bt_select.php';
    ?>

    <?php
    $selId = 'type';
    $selName = 'type';
    $selLabel = 'Type';
    $selOptions = [
      ['value' => 'income', 'label' => 'Income'],
      ['value' => 'expense', 'label' => 'Expense'],
      ['value' => 'transfer', 'label' => 'Transfer'],
    ];
    $selValue = (string)($type ?? '');
    $selPlaceholder = 'All types';
    include BT_ROOT . '/templates/partials/bt_select.php';
    ?>

    <div class="grid grid-cols-2 gap-4">
      <div>
        <?php
        $calId = 'from';
        $calName = 'from';
        $calLabel = 'From';
        $calValue = $from ?? '';
        include BT_ROOT . '/templates/partials/bt_calendar.php';
        ?>
      </div>
      <div>
        <?php
        $calId = 'to';
        $calName = 'to';
        $calLabel = 'To';
        $calValue = $to ?? '';
        include BT_ROOT . '/templates/partials/bt_calendar.php';
        ?>
      </div>
    </div>
  </div>
  <div class="mt-4 flex flex-wrap items-center gap-2">
    <button type="submit" class="bt-btn bt-btn-primary"><i data-lucide="filter" class="h-4 w-4"></i> Apply filters</button>
    <a href="<?= e(url('/transactions')) ?>" class="bt-btn bt-btn-secondary">Reset</a>
    <span class="ml-auto text-xs text-slate-400 dark:text-slate-500">Showing <?= (int)$count ?> transaction<?= $count === 1 ? '' : 's' ?></span>
  </div>
</form>

<?php if (!$transactions): ?>
  <div class="bt-card p-8 text-center">
    <p class="text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">No transactions match these filters.</p>
    <a href="<?= e(url('/transactions/new')) ?>" class="bt-btn bt-btn-primary mt-4">Add one</a>
  </div>
<?php else: ?>
  <div class="bt-card overflow-hidden">
    <div class="overflow-x-auto">
      <table class="bt-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Type</th>
            <th>Category / Flow</th>
            <th>Holding</th>
            <th class="text-right">Amount</th>
            <th class="text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transactions as $t): ?>
            <?php
            $isIncome = $t['type'] === 'income';
            $isExpense = $t['type'] === 'expense';
            $isTransfer = $t['type'] === 'transfer';
            ?>
            <tr>
              <td class="whitespace-nowrap text-slate-500 dark:text-slate-400"><?= e(fmt_date($t['occurred_at'])) ?></td>
              <td>
                <span class="bt-badge <?= $isIncome ? 'bt-badge-income' : ($isExpense ? 'bt-badge-expense' : 'bt-badge-transfer') ?>"><?= e(ucfirst($t['type'])) ?></span>
              </td>
              <td class="font-semibold text-slate-800 dark:text-slate-200">
                <?php if ($isTransfer): ?>
                  <?= e($t['holding_name'] ?? '—') ?> → <?= e($t['to_holding_name'] ?? '—') ?>
                <?php else: ?>
                  <?= e($t['category_name'] ?? 'Uncategorized') ?>
                <?php endif; ?>
                <?php if (($t['note'] ?? '') !== ''): ?><p class="mt-1 max-w-xs truncate text-xs text-slate-400"><?= e($t['note']) ?></p><?php endif; ?>
              </td>
              <td class="whitespace-nowrap text-slate-600 dark:text-slate-400"><?= e($t['holding_name'] ?? '—') ?></td>
              <td class="whitespace-nowrap text-right font-bold <?= $isIncome ? 'text-emerald-600' : ($isExpense ? 'text-rose-600' : 'text-slate-700 dark:text-slate-300') ?>">
                <?= $isIncome ? '+' : ($isExpense ? '−' : '') ?> <?= e(money($t['amount'])) ?>
              </td>
              <td class="whitespace-nowrap text-right">
                <div class="inline-flex items-center gap-1">
                  <a href="<?= e(url('/transactions/' . (int)$t['id'] . '/edit')) ?>" class="rounded-lg p-1.5 text-slate-400 dark:text-slate-500 transition hover:bg-slate-100 dark:bg-slate-700 hover:text-slate-700 dark:text-slate-300" aria-label="Edit <?= e($t['id']) ?>">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                  </a>
                  <form method="post" action="<?= e(url('/transactions/' . (int)$t['id'] . '/delete')) ?>" class="inline" onsubmit="return confirm('Delete this transaction?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="rounded-lg p-1.5 text-slate-400 dark:text-slate-500 transition hover:bg-red-50 dark:bg-red-900/20 hover:text-red-600" aria-label="Delete <?= e($t['id']) ?>">
                      <i data-lucide="trash-2" class="h-4 w-4"></i>
                    </button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
<?php endif; ?>
