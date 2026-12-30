<?php
$occ = (string)($old['occurred_at'] ?? '');
if ($occ !== '' && strpos($occ, 'T') === false) {
    $ts = strtotime($occ);
    $occ = $ts !== false ? date('Y-m-d\TH:i', $ts) : '';
}
if ($occ === '') {
    $occ = date('Y-m-d\TH:i');
}
?>
<div class="mb-6">
  <h1 class="text-2xl font-extrabold tracking-tight text-slate-900">Transfers</h1>
  <p class="mt-1 text-sm text-slate-500">Move money between your own holdings. Transfers do not count as income or expenses.</p>
</div>

<div class="grid gap-6 lg:grid-cols-5">
  <div class="lg:col-span-2">
    <div class="bt-card p-5 sm:p-6">
      <h2 class="text-base font-bold text-slate-900">New transfer</h2>
      <?php if (count($holdings) < 2): ?>
        <p class="mt-3 text-sm text-slate-500">You need at least two holdings to make a transfer.</p>
        <a href="<?= e(url('/holdings')) ?>" class="bt-btn bt-btn-primary mt-4">Go to holdings</a>
      <?php else: ?>
        <?php if (!empty($errors)): ?>
          <div class="mt-3 rounded-xl border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-800">
            <?php foreach ($errors as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
          </div>
        <?php endif; ?>
        <form method="post" action="<?= e(url('/transfers')) ?>" class="mt-4 space-y-4" novalidate>
          <?= csrf_field() ?>
          <div>
            <label class="bt-label" for="from_holding">From</label>
            <select class="bt-input" id="from_holding" name="holding_id" required>
              <option value="">Choose a holding</option>
              <?php foreach ($holdings as $h): ?>
                <option value="<?= (int)$h['id'] ?>" <?= ((string)($old['holding_id'] ?? '') === (string)$h['id']) ? 'selected' : '' ?>><?= e($h['name']) ?> · <?= e(money($h['balance'])) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div>
            <label class="bt-label" for="to_holding">To</label>
            <select class="bt-input" id="to_holding" name="to_holding_id" required>
              <option value="">Choose a holding</option>
              <?php foreach ($holdings as $h): ?>
                <option value="<?= (int)$h['id'] ?>" <?= ((string)($old['to_holding_id'] ?? '') === (string)$h['id']) ? 'selected' : '' ?>><?= e($h['name']) ?> · <?= e(money($h['balance'])) ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div class="grid gap-4 sm:grid-cols-2">
            <div>
              <label class="bt-label" for="transfer_amount">Amount (ETB)</label>
              <input class="bt-input" id="transfer_amount" name="amount" value="<?= e($old['amount'] ?? '') ?>" placeholder="0.00" inputmode="decimal" required>
            </div>
            <div>
              <label class="bt-label" for="transfer_date">Date and time</label>
              <input class="bt-input" type="datetime-local" id="transfer_date" name="occurred_at" value="<?= e($occ) ?>" required>
            </div>
          </div>
          <div>
            <label class="bt-label" for="transfer_note">Note <span class="font-normal text-slate-400">(optional)</span></label>
            <input class="bt-input" id="transfer_note" name="note" value="<?= e($old['note'] ?? '') ?>" maxlength="255" placeholder="e.g. Top up Telebirr">
          </div>
          <button class="bt-btn bt-btn-primary w-full" type="submit"><i data-lucide="repeat" class="h-4 w-4"></i> Save transfer</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <div class="lg:col-span-3">
    <div class="bt-card overflow-hidden">
      <div class="border-b border-slate-100 px-5 py-4">
        <h2 class="text-base font-bold text-slate-900">Recent transfers</h2>
      </div>
      <?php if (!$transfers): ?>
        <div class="p-8 text-center text-sm text-slate-500">No transfers yet.</div>
      <?php else: ?>
        <div class="overflow-x-auto">
          <table class="bt-table">
            <thead>
              <tr><th>Date</th><th>From → To</th><th class="text-right">Amount</th><th class="text-right">Actions</th></tr>
            </thead>
            <tbody>
              <?php foreach ($transfers as $t): ?>
                <tr>
                  <td class="whitespace-nowrap text-slate-500"><?= e(fmt_datetime($t['occurred_at'])) ?></td>
                  <td>
                    <span class="font-semibold text-slate-800"><?= e($t['holding_name']) ?> → <?= e($t['to_holding_name']) ?></span>
                    <?php if ($t['note'] !== ''): ?><p class="mt-0.5 text-xs text-slate-400"><?= e($t['note']) ?></p><?php endif; ?>
                  </td>
                  <td class="whitespace-nowrap text-right font-bold text-slate-700"><?= e(money($t['amount'])) ?></td>
                  <td class="whitespace-nowrap text-right">
                    <form method="post" action="<?= e(url('/transactions/' . (int)$t['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this transfer?');" class="inline">
                      <?= csrf_field() ?>
                      <button type="submit" class="rounded-lg p-1.5 text-slate-400 transition hover:bg-red-50 hover:text-red-600" aria-label="Delete">
                        <i data-lucide="trash-2" class="h-4 w-4"></i>
                      </button>
                    </form>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </div>
  </div>
</div>
