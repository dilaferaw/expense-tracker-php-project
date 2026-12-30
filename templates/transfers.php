<?php
$count = count($transfers);
?>
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
  <div>
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Transfers</h1>
    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">Move money between your holdings. Does not change your total balance.</p>
  </div>
  <a href="<?= e(url('/transactions/new')) ?>" class="bt-btn bt-btn-primary"><i data-lucide="plus" class="h-4 w-4"></i> New transfer</a>
</div>

<form method="get" action="<?= e(url('/transfers')) ?>" class="bt-card mb-6 p-5">
  <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
    <?php
    $selOpts = [];
    foreach ($holdings as $h) {
      $selOpts[] = ['value' => (int)$h['id'], 'label' => $h['name']];
    }
    $selId = 'holding_id';
    $selName = 'holding_id';
    $selLabel = 'From holding';
    $selOptions = $selOpts;
    $selValue = (string)($holdingId ?? '');
    $selPlaceholder = 'All holdings';
    include BT_ROOT . '/templates/partials/bt_select.php';
    ?>

    <div>
      <?php
      $calId = 'from';
      $calName = 'from';
      $calLabel = 'From date';
      $calValue = $from ?? '';
      include BT_ROOT . '/templates/partials/bt_calendar.php';
      ?>
    </div>
    <div>
      <?php
      $calId = 'to';
      $calName = 'to';
      $calLabel = 'To date';
      $calValue = $to ?? '';
      include BT_ROOT . '/templates/partials/bt_calendar.php';
      ?>
    </div>
  </div>
  <div class="mt-4 flex flex-wrap items-center gap-2">
    <button type="submit" class="bt-btn bt-btn-primary"><i data-lucide="filter" class="h-4 w-4"></i> Apply filters</button>
    <a href="<?= e(url('/transfers')) ?>" class="bt-btn bt-btn-secondary">Reset</a>
    <span class="ml-auto text-xs text-slate-400 dark:text-slate-500">Showing <?= (int)$count ?> transfer<?= $count === 1 ? '' : 's' ?></span>
  </div>
</form>

<?php if (!$transfers): ?>
  <div class="bt-card p-8 text-center">
    <p class="text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">No transfers match these filters.</p>
    <a href="<?= e(url('/transactions/new')) ?>" class="bt-btn bt-btn-primary mt-4">Add one</a>
  </div>
<?php else: ?>
  <div class="bt-card overflow-hidden">
    <div class="overflow-x-auto">
      <table class="bt-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>From</th>
            <th>To</th>
            <th class="text-right">Amount</th>
            <th>Note</th>
            <th class="text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transfers as $t): ?>
            <tr>
              <td class="whitespace-nowrap text-slate-500 dark:text-slate-400"><?= e(fmt_date($t['occurred_at'])) ?></td>
              <td class="font-semibold text-slate-800 dark:text-slate-200"><?= e($t['holding_name'] ?? '—') ?></td>
              <td class="font-semibold text-slate-800 dark:text-slate-200"><?= e($t['to_holding_name'] ?? '—') ?></td>
              <td class="whitespace-nowrap text-right font-bold text-slate-700 dark:text-slate-300"><?= e(money($t['amount'])) ?></td>
              <td class="text-slate-500 dark:text-slate-400 dark:text-slate-500"><?= e($t['note'] ?? '') ?></td>
              <td class="whitespace-nowrap text-right">
                <div class="inline-flex items-center gap-1">
                  <a href="<?= e(url('/transactions/' . (int)$t['id'] . '/edit')) ?>" class="rounded-lg p-1.5 text-slate-400 dark:text-slate-500 transition hover:bg-slate-100 dark:bg-slate-700 hover:text-slate-700 dark:text-slate-300" aria-label="Edit transfer <?= (int)$t['id'] ?>">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                  </a>
                  <form method="post" action="<?= e(url('/transactions/' . (int)$t['id'] . '/delete')) ?>" class="inline" onsubmit="return confirm('Delete this transfer?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="rounded-lg p-1.5 text-slate-400 dark:text-slate-500 transition hover:bg-red-50 dark:bg-red-900/20 hover:text-red-600" aria-label="Delete transfer <?= (int)$t['id'] ?>">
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
