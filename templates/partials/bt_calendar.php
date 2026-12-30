<?php
// expects: $calId, $calName, $calLabel, $calValue, optional $calType ('date' or 'datetime-local')
$calType = $calType ?? 'date';
?>
<div class="bt-field" x-data="btDate" x-init="init()">
  <label class="bt-label" for="<?= e($calId) ?>"><?= e($calLabel) ?></label>
  <button type="button" class="bt-trigger" @click="open = !open" @keydown.escape="open = false" :aria-expanded="open.toString()">
    <span x-text="label"></span>
    <i data-lucide="calendar" class="h-4 w-4 text-slate-400"></i>
  </button>
  <input x-ref="input" type="hidden" id="<?= e($calId) ?>" name="<?= e($calName) ?>" value="<?= e($calValue) ?>">
  <div class="bt-popup bt-calendar" x-show="open" x-cloak @click.outside="open = false" x-transition>
    <div class="mb-2 flex items-center justify-between">
      <button type="button" class="bt-cal-nav" @click="prev()" aria-label="Previous month">‹</button>
      <span class="text-sm font-semibold text-slate-800 dark:text-slate-200" x-text="monthLabel"></span>
      <button type="button" class="bt-cal-nav" @click="next()" aria-label="Next month">›</button>
    </div>
    <div class="bt-cal-grid mb-1">
      <?php foreach (['Su','Mo','Tu','We','Th','Fr','Sa'] as $d): ?>
        <div class="bt-cal-dow"><?= e($d) ?></div>
      <?php endforeach; ?>
    </div>
    <div class="bt-cal-grid">
      <template x-for="day in days" :key="day.iso || ('b'+day.d)">
        <button type="button" class="bt-cal-day" :class="{ 'is-blank': day.blank, 'is-today': day.today, 'is-selected': day.selected }" :disabled="day.blank" @click="!day.blank && pick(day.iso)" x-text="day.d"></button>
      </template>
    </div>
    <div class="mt-3 flex items-center justify-between gap-2 border-t border-slate-100 dark:border-slate-700 pt-3" x-show="isDateTime">
      <label class="text-xs font-semibold text-slate-500 dark:text-slate-400">Time</label>
      <input type="time" class="bt-input" style="width:7rem;padding:0.375rem 0.5rem;font-size:0.8125rem" x-model="time" @change="updateTime()">
    </div>
    <div class="mt-3 flex items-center justify-between gap-2">
      <button type="button" class="bt-link" @click="clear()">Clear</button>
      <button type="button" class="bt-link" @click="goToday()">Today</button>
    </div>
  </div>
</div>
