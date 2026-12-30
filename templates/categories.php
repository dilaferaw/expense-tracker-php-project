<div class="mb-6">
  <h1 class="text-2xl font-extrabold tracking-tight text-slate-900 dark:text-slate-100">Categories</h1>
  <p class="mt-1 text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">Group your income and expenses so reports make sense.</p>
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
  <div class="space-y-6 lg:col-span-2">
    <?php
    $groups = [
        'expense' => ['title' => 'Expense categories', 'badge' => 'bt-badge-expense'],
        'income' => ['title' => 'Income categories', 'badge' => 'bt-badge-income'],
    ];
    ?>
    <?php foreach ($groups as $kind => $meta): ?>
      <section class="bt-card p-5">
        <h2 class="mb-4 text-base font-bold text-slate-900 dark:text-slate-100"><?= e($meta['title']) ?></h2>
        <?php
        $list = [];
        foreach ($categories as $c) {
            if ($c['kind'] === $kind) {
                $list[] = $c;
            }
        }
        ?>
        <?php if (!$list): ?>
          <p class="text-sm text-slate-500 dark:text-slate-400 dark:text-slate-500">No categories yet.</p>
        <?php else: ?>
          <ul class="divide-y divide-slate-100 dark:divide-slate-700">
            <?php foreach ($list as $c): ?>
              <li class="flex items-center justify-between gap-3 py-2.5">
                <div class="flex items-center gap-3">
                  <span class="bt-badge <?= e($meta['badge']) ?>"><?= e($kind === 'income' ? 'Income' : 'Expense') ?></span>
                  <span class="text-sm font-semibold text-slate-800 dark:text-slate-200"><?= e($c['name']) ?></span>
                  <span class="text-xs text-slate-400 dark:text-slate-500"><?= (int)$c['used_count'] ?> used</span>
                </div>
                <form method="post" action="<?= e(url('/categories/' . (int)$c['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this category?');">
                  <?= csrf_field() ?>
                  <button type="submit" class="rounded-lg p-1.5 text-slate-400 dark:text-slate-500 transition hover:bg-red-50 dark:bg-red-900/20 hover:text-red-600" aria-label="Delete <?= e($c['name']) ?>">
                    <i data-lucide="trash-2" class="h-4 w-4"></i>
                  </button>
                </form>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </section>
    <?php endforeach; ?>
  </div>

  <div class="lg:col-span-1">
    <div class="bt-card p-5 lg:sticky lg:top-6">
      <h2 class="text-base font-bold text-slate-900 dark:text-slate-100">Add category</h2>
      <form method="post" action="<?= e(url('/categories')) ?>" class="mt-4 space-y-4">
        <?= csrf_field() ?>
        <div>
          <label class="bt-label" for="cat-name">Name</label>
          <input class="bt-input" id="cat-name" name="name" placeholder="e.g. Coffee, Bonus" maxlength="60" required>
        </div>
        <div>
          <?php
          $selId = 'cat-kind';
          $selName = 'kind';
          $selLabel = 'Type';
          $selOptions = [['value' => 'expense', 'label' => 'Expense'], ['value' => 'income', 'label' => 'Income']];
          $selValue = 'expense';
          include BT_ROOT . '/templates/partials/bt_select.php';
          ?>
        </div>
        <button class="bt-btn bt-btn-primary w-full" type="submit"><i data-lucide="plus" class="h-4 w-4"></i> Add category</button>
      </form>
    </div>
  </div>
</div>
