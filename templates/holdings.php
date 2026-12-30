<div class="mb-6">
  <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Holdings</h1>
  <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">Your banks, mobile money wallets and cash. Balances update from your transactions.</p>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
  <div class="space-y-4 lg:col-span-2">
    <?php if (!$holdings): ?>
      <div class="bt-card p-8 text-center">
        <p class="text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">No holdings yet. Add your first one with the form.</p>
      </div>
    <?php endif; ?>
    <?php foreach ($holdings as $h): ?>
      <div class="bt-card p-5">
        <div class="flex items-start justify-between gap-3">
          <div class="flex items-center gap-3">
            <span class="flex h-11 w-11 items-center justify-center rounded-xl bg-brand-50 dark:bg-brand-900/30 text-brand-600"><i data-lucide="landmark" class="h-5 w-5"></i></span>
            <div>
              <h2 class="text-base font-bold text-slate-900 dark:text-slate-100"><?= e($h['name']) ?></h2>
              <p class="text-xs text-slate-500 dark:text-slate-400 dark:text-slate-500"><?= e(holding_type_label((string)$h['type'])) ?> · Opening <?= e(money($h['opening_balance'])) ?></p>
            </div>
          </div>
          <p class="shrink-0 text-lg font-extrabold tracking-tight <?= (float)$h['balance'] < 0 ? 'text-rose-600' : 'text-slate-900 dark:text-slate-100' ?>"><?= e(money($h['balance'])) ?></p>
        </div>
        <details class="group mt-4">
          <summary class="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-slate-500 dark:text-slate-400 dark:text-slate-500 hover:text-slate-800 dark:text-slate-200">
            <i data-lucide="settings-2" class="h-3.5 w-3.5"></i> Edit or delete
          </summary>
          <div class="mt-3 grid grid-cols-1 gap-4 border-t border-slate-100 dark:border-slate-700 pt-4 sm:grid-cols-2">
            <form method="post" action="<?= e(url('/holdings/' . (int)$h['id'] . '/update')) ?>" class="space-y-3">
              <?= csrf_field() ?>
              <div>
                <label class="bt-label" for="name-<?= (int)$h['id'] ?>">Name</label>
                <input class="bt-input" id="name-<?= (int)$h['id'] ?>" name="name" value="<?= e($h['name']) ?>" maxlength="80" required>
              </div>
              <div>
                <?php
                $selOpts = [];
                foreach ($types as $key => $label) {
                  $selOpts[] = ['value' => $key, 'label' => $label];
                }
                $selId = 'type-' . (int)$h['id'];
                $selName = 'type';
                $selLabel = 'Type';
                $selOptions = $selOpts;
                $selValue = $h['type'];
                include BT_ROOT . '/templates/partials/bt_select.php';
                ?>
              </div>
              <div>
                <label class="bt-label" for="opening-<?= (int)$h['id'] ?>">Opening balance (ETB)</label>
                <input class="bt-input" id="opening-<?= (int)$h['id'] ?>" name="opening_balance" value="<?= e(number_format((float)$h['opening_balance'], 2, '.', '')) ?>" inputmode="decimal" required>
              </div>
              <button class="bt-btn bt-btn-primary bt-btn-sm" type="submit">Save changes</button>
            </form>
            <div class="flex flex-col justify-end">
              <form method="post" action="<?= e(url('/holdings/' . (int)$h['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this holding?');">
                <?= csrf_field() ?>
                <button class="bt-btn bt-btn-danger bt-btn-sm" type="submit"><i data-lucide="trash-2" class="h-3.5 w-3.5"></i> Delete holding</button>
              </form>
              <p class="mt-2 text-xs text-slate-400 dark:text-slate-500">You can delete a holding only when it has no transactions.</p>
            </div>
          </div>
        </details>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="lg:col-span-1">
    <div class="bt-card p-5 lg:sticky lg:top-6">
      <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Add holding</h2>
      <?php if (!empty($errors)): ?>
        <div class="mt-3 rounded-xl border border-red-200 bg-red-50 dark:bg-red-900/20 px-3 py-2 text-xs text-red-800">
          <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
        </div>
      <?php endif; ?>
      <form method="post" action="<?= e(url('/holdings')) ?>" class="mt-4 space-y-4" novalidate>
        <?= csrf_field() ?>
        <div>
          <label class="bt-label" for="new-name">Name</label>
          <input class="bt-input" id="new-name" name="name" value="<?= e($old['name'] ?? '') ?>" placeholder="e.g. CBE, Telebirr, Cash" maxlength="80" required>
        </div>
        <div>
          <?php
          $selOpts = [];
          foreach ($types as $key => $label) {
            $selOpts[] = ['value' => $key, 'label' => $label];
          }
          $selId = 'new-type';
          $selName = 'type';
          $selLabel = 'Type';
          $selOptions = $selOpts;
          $selValue = $old['type'] ?? '';
          include BT_ROOT . '/templates/partials/bt_select.php';
          ?>
        </div>
        <div>
          <label class="bt-label" for="new-opening">Opening balance (ETB)</label>
          <input class="bt-input" id="new-opening" name="opening_balance" value="<?= e($old['opening_balance'] ?? '0.00') ?>" inputmode="decimal" required>
        </div>
        <button class="bt-btn bt-btn-primary w-full" type="submit"><i data-lucide="plus" class="h-4 w-4"></i> Add holding</button>
      </form>
    </div>
  </div>
</div>
