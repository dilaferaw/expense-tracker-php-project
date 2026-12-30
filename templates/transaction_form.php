<?php
$isEdit = ($mode === 'edit' && is_array($transaction));
$currentType = (string)($old['type'] ?? 'expense');
if (!in_array($currentType, ['income', 'expense', 'transfer'], true)) {
    $currentType = 'expense';
}
$occ = (string)($old['occurred_at'] ?? '');
if ($occ !== '' && strpos($occ, 'T') === false) {
    $ts = strtotime($occ);
    $occ = $ts !== false ? date('Y-m-d\TH:i', $ts) : '';
}
if ($occ === '') {
    $occ = date('Y-m-d\TH:i');
}
$action = $isEdit ? url('/transactions/' . (int)$transaction['id'] . '/update') : url('/transactions');
$incomeCats = [];
$expenseCats = [];
foreach ($categories as $c) {
    if ($c['kind'] === 'income') {
        $incomeCats[] = $c;
    } else {
        $expenseCats[] = $c;
    }
}
?>
<div class="mb-6">
  <a href="<?= e(url('/transactions')) ?>" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-500 dark:text-slate-400 dark:text-slate-500 hover:text-slate-800 dark:text-slate-200"><i data-lucide="arrow-left" class="h-3.5 w-3.5"></i> Back to transactions</a>
  <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-slate-900 dark:text-slate-100"><?= $isEdit ? 'Edit transaction' : 'New transaction' ?></h1>
  <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500"><?= $isEdit ? 'Change the details and save.' : 'Record money in, money out, or move money between your holdings.' ?></p>
</div>

<div class="bt-card mx-auto max-w-2xl p-6 sm:p-7">
  <?php if (!empty($errors)): ?>
    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 dark:bg-red-900/20 px-4 py-3 text-sm text-red-800">
      <ul class="list-disc space-y-1 pl-4">
        <?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <form method="post" action="<?= e($action) ?>" class="space-y-5" x-data="{ type: '<?= e($currentType) ?>' }" novalidate>
    <?= csrf_field() ?>

    <div>
      <span class="bt-label">Type</span>
      <div class="grid grid-cols-3 gap-2">
        <?php foreach (['expense' => 'Expense', 'income' => 'Income', 'transfer' => 'Transfer'] as $key => $label): ?>
          <label class="flex cursor-pointer items-center justify-center gap-2 rounded-xl border px-3 py-2.5 text-sm font-semibold transition" :class="type === '<?= e($key) ?>' ? 'border-brand-500 bg-brand-50 dark:bg-brand-900/30 text-brand-700 dark:text-brand-300 ring-2 ring-brand-500/20' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-400 dark:text-slate-500 hover:bg-slate-50 dark:bg-slate-900'">
            <input type="radio" name="type" value="<?= e($key) ?>" x-model="type" class="sr-only" <?= $currentType === $key ? 'checked' : '' ?>>
            <?= e($label) ?>
          </label>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
      <div>
        <label class="bt-label" for="amount">Amount (ETB)</label>
        <input class="bt-input" type="text" id="amount" name="amount" value="<?= e($old['amount'] ?? '') ?>" placeholder="0.00" inputmode="decimal" required>
      </div>
      <div>
        <?php
        $calId = 'occurred_at';
        $calName = 'occurred_at';
        $calLabel = 'Date and time';
        $calValue = $occ;
        $calType = 'datetime-local';
        include BT_ROOT . '/templates/partials/bt_calendar.php';
        ?>
      </div>
    </div>

    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
      <div>
        <?php
        $selOpts = [];
        foreach ($holdings as $h) {
          $selOpts[] = ['value' => (int)$h['id'], 'label' => $h['name']];
        }
        $selId = 'holding_id';
        $selName = 'holding_id';
        $selLabel = 'Holding';
        $selOptions = $selOpts;
        $selValue = $old['holding_id'] ?? '';
        $selPlaceholder = 'Choose a holding';
        include BT_ROOT . '/templates/partials/bt_select.php';
        ?>
      </div>
      <div x-show="type === 'transfer'">
        <?php
        $selOpts = [];
        foreach ($holdings as $h) {
          $selOpts[] = ['value' => (int)$h['id'], 'label' => $h['name']];
        }
        $selId = 'to_holding_id';
        $selName = 'to_holding_id';
        $selLabel = 'To holding';
        $selOptions = $selOpts;
        $selValue = $old['to_holding_id'] ?? '';
        $selPlaceholder = 'Choose a holding';
        include BT_ROOT . '/templates/partials/bt_select.php';
        ?>
      </div>
    </div>

    <div x-show="type !== 'transfer'">
      <?php
      $selId = 'category_id';
      $selName = 'category_id';
      $selLabel = 'Category';
      $selOptgroups = [
        ['label' => 'Expense categories', 'options' => array_map(static function ($c) { return ['value' => (int)$c['id'], 'label' => $c['name']]; }, $expenseCats)],
        ['label' => 'Income categories', 'options' => array_map(static function ($c) { return ['value' => (int)$c['id'], 'label' => $c['name']]; }, $incomeCats)],
      ];
      $selValue = $old['category_id'] ?? '';
      $selPlaceholder = 'Choose a category';
      include BT_ROOT . '/templates/partials/bt_select.php';
      ?>
      <p class="mt-1.5 text-xs text-slate-400 dark:text-slate-500">Choose a category that matches the type.</p>
    </div>

    <div>
      <label class="bt-label" for="note">Note <span class="font-normal text-slate-400 dark:text-slate-500">(optional)</span></label>
      <textarea class="bt-input" id="note" name="note" rows="2" maxlength="255" placeholder="e.g. Lunch at Habesha"><?= e($old['note'] ?? '') ?></textarea>
    </div>

    <div class="flex flex-col-reverse gap-3 pt-2 sm:flex-row sm:justify-end">
      <a href="<?= e(url('/transactions')) ?>" class="bt-btn bt-btn-secondary">Cancel</a>
      <button class="bt-btn bt-btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Save transaction' ?></button>
    </div>
  </form>
</div>
