<?php
$typeFilters = ['all' => 'All', 'income' => 'Income', 'expense' => 'Expense', 'transfer' => 'Transfer'];
?>
<div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
  <div>
    <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Transactions</h1>
    <p class="mt-1 text-sm text-slate-500">All your income, expenses and transfers in one place.</p>
  </div>
  <a href="<?= e(url('/transactions/new')) ?>" class="bt-btn bt-btn-primary self-start sm:self-auto"><i data-lucide="plus" class="h-4 w-4"></i> New transaction</a>
</div>

<div class="mb-4 flex flex-wrap gap-2">
  <?php foreach ($typeFilters as $key => $label): ?>
    <a href="<?= e(url('/transactions' . ($key === 'all' ? '' : '?type=' . $key))) ?>" class="rounded-full px-3.5 py-1.5 text-xs font-semibold transition <?= $type === $key ? 'bg-brand-600 text-white shadow-sm' : 'border border-slate-200 bg-white text-slate-600 hover:bg-slate-50' ?>"><?= e($label) ?></a>
  <?php endforeach; ?>
</div>

<div class="bt-card overflow-hidden">
  <?php if (!$transactions): ?>
    <div class="p-8 text-center">
      <p class="text-sm text-slate-500">No transactions found.</p>
      <a href="<?= e(url('/transactions/new')) ?>" class="bt-btn bt-btn-primary mt-4">Add a transaction</a>
    </div>
  <?php else: ?>
    <div class="overflow-x-auto">
      <table class="bt-table">
        <thead>
          <tr>
            <th>Date</th>
            <th>Details</th>
            <th>Holding</th>
            <th class="text-right">Amount</th>
            <th class="text-right">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($transactions as $t): $isIncome = $t['type'] === 'income'; $isExpense = $t['type'] === 'expense'; ?>
            <tr>
              <td class="whitespace-nowrap text-slate-500"><?= e(fmt_date($t['occurred_at'])) ?></td>
              <td>
                <div class="flex items-center gap-2">
                  <span class="bt-badge <?= $isIncome ? 'bt-badge-income' : ($isExpense ? 'bt-badge-expense' : 'bt-badge-transfer') ?>"><?= e(ucfirst($t['type'])) ?></span>
                  <span class="font-semibold text-slate-800"><?= e($t['type'] === 'transfer' ? 'Transfer' : ($t['category_name'] ?? 'Uncategorized')) ?></span>
                </div>
                <?php if ($t['note'] !== ''): ?><p class="mt-1 max-w-xs truncate text-xs text-slate-400"><?= e($t['note']) ?></p><?php endif; ?>
              </td>
              <td class="whitespace-nowrap text-slate-600">
                <?php if ($t['type'] === 'transfer'): ?>
                  <?= e($t['holding_name'] ?? '—') ?> → <?= e($t['to_holding_name'] ?? '—') ?>
                <?php else: ?>
                  <?= e($t['holding_name'] ?? '—') ?>
                <?php endif; ?>
              </td>
              <td class="whitespace-nowrap text-right font-bold <?= $isIncome ? 'text-emerald-600' : ($isExpense ? 'text-rose-600' : 'text-slate-700') ?>">
                <?= $isIncome ? '+' : ($isExpense ? '−' : '') ?> <?= e(money($t['amount'])) ?>
              </td>
              <td class="whitespace-nowrap text-right">
                <div class="inline-flex items-center gap-1">
                  <a href="<?= e(url('/transactions/' . (int)$t['id'] . '/edit')) ?>" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-800" aria-label="Edit">
                    <i data-lucide="pencil" class="h-4 w-4"></i>
                  </a>
                  <form method="post" action="<?= e(url('/transactions/' . (int)$t['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this transaction?');">
                    <?= csrf_field() ?>
                    <button type="submit" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-red-50 hover:text-red-600" aria-label="Delete">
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
  <?php endif; ?>
</div>
