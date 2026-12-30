<?php
// expects: $selId, $selName, $selLabel, $selOptions (array of ['value','label']),
// optional: $selValue, $selPlaceholder, $selOptgroups (array of ['label','options'])
$selValue = $selValue ?? '';
$selPlaceholder = $selPlaceholder ?? '';
$selOptgroups = $selOptgroups ?? [];
?>
<div class="bt-field" x-data="btSelect" x-init="init()">
  <label class="bt-label" for="<?= e($selId) ?>"><?= e($selLabel) ?></label>
  <button type="button" class="bt-trigger" :aria-expanded="open.toString()" @click="open = !open" @keydown.escape="open = false">
    <span x-text="label || '<?= e($selPlaceholder !== '' ? $selPlaceholder : 'Choose...') ?>'" :class="label ? '' : 'text-slate-400 dark:text-slate-500'"></span>
    <i data-lucide="chevron-down" class="h-4 w-4 text-slate-400"></i>
  </button>
  <select x-ref="select" id="<?= e($selId) ?>" name="<?= e($selName) ?>" class="sr-only" @change="refresh()">
    <?php if ($selPlaceholder !== ''): ?>
      <option value="" <?= $selValue === '' ? 'selected' : '' ?>><?= e($selPlaceholder) ?></option>
    <?php endif; ?>
    <?php foreach ($selOptgroups as $grp): ?>
      <?php if (!empty($grp['options'])): ?>
        <optgroup label="<?= e($grp['label']) ?>">
          <?php foreach ($grp['options'] as $opt): ?>
            <option value="<?= e($opt['value']) ?>" <?= ((string)$selValue === (string)$opt['value']) ? 'selected' : '' ?>><?= e($opt['label']) ?></option>
          <?php endforeach; ?>
        </optgroup>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php foreach ($selOptions as $opt): ?>
      <option value="<?= e($opt['value']) ?>" <?= ((string)$selValue === (string)$opt['value']) ? 'selected' : '' ?>><?= e($opt['label']) ?></option>
    <?php endforeach; ?>
  </select>
  <div class="bt-popup" x-show="open" x-cloak @click.outside="open = false" x-transition>
    <?php foreach ($selOptgroups as $grp): ?>
      <?php if (!empty($grp['options'])): ?>
        <div class="px-2 py-1 text-xs font-semibold uppercase tracking-wide text-slate-400 dark:text-slate-500"><?= e($grp['label']) ?></div>
        <?php foreach ($grp['options'] as $opt): ?>
          <button type="button" class="bt-option" :class="value === '<?= e($opt['value']) ?>' ? 'is-selected' : ''" @click="choose('<?= e($opt['value']) ?>')">
            <span><?= e($opt['label']) ?></span>
            <i data-lucide="check" class="h-4 w-4" x-show="value === '<?= e($opt['value']) ?>'" x-cloak></i>
          </button>
        <?php endforeach; ?>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php foreach ($selOptions as $opt): ?>
      <button type="button" class="bt-option" :class="value === '<?= e($opt['value']) ?>' ? 'is-selected' : ''" @click="choose('<?= e($opt['value']) ?>')">
        <span><?= e($opt['label']) ?></span>
        <i data-lucide="check" class="h-4 w-4" x-show="value === '<?= e($opt['value']) ?>'" x-cloak></i>
      </button>
    <?php endforeach; ?>
  </div>
</div>
