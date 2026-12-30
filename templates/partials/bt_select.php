<div class="bt-field" x-data="btSelect" @click.outside="open = false">
  <label class="bt-label" for="<?= e($selId) ?>"><?= e($selLabel) ?></label>
  <select id="<?= e($selId) ?>" name="<?= e($selName) ?>" x-ref="select" class="bt-input" x-show="!ready">
    <?php foreach ($selOptions as $opt): ?>
      <option value="<?= e($opt['value']) ?>" <?= ((string)$opt['value'] === (string)$selValue) ? 'selected' : '' ?>><?= e($opt['label']) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="button" class="bt-trigger" x-show="ready" x-cloak @click="open = !open" :aria-expanded="open.toString()">
    <span class="truncate" x-text="label"></span>
    <i data-lucide="chevron-down" class="h-4 w-4 shrink-0 text-slate-400"></i>
  </button>
  <div class="bt-popup" x-show="open" x-cloak>
    <template x-for="opt in options" :key="opt.value">
      <button type="button" class="bt-option" :class="{ 'is-selected': value === opt.value }" @click="choose(opt.value)">
        <span class="truncate" x-text="opt.label"></span>
        <span x-show="value === opt.value" class="font-bold text-brand-600">✓</span>
      </button>
    </template>
  </div>
</div>
