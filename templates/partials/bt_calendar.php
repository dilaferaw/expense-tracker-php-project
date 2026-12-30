<div class="bt-field" x-data="btDate" @click.outside="open = false">
  <label class="bt-label" for="<?= e($calId) ?>"><?= e($calLabel) ?></label>
  <input type="date" id="<?= e($calId) ?>" name="<?= e($calName) ?>" x-ref="input" value="<?= e($calValue) ?>" class="bt-input" x-show="!ready">
  <button type="button" class="bt-trigger" x-show="ready" x-cloak @click="open = !open" :aria-expanded="open.toString()">
    <span class="truncate" x-text="label"></span>
    <i data-lucide="calendar" class="h-4 w-4 shrink-0 text-slate-400"></i>
  </button>
  <div class="bt-popup bt-calendar" x-show="open" x-cloak>
    <div class="mb-2 flex items-center justify-between">
      <button type="button" class="bt-cal-nav" @click="prev()" aria-label="Previous month">‹</button>
      <div class="text-sm font-semibold text-slate-800" x-text="monthLabel"></div>
      <button type="button" class="bt-cal-nav" @click="next()" aria-label="Next month">›</button>
    </div>
    <div class="bt-cal-grid mb-1">
      <template x-for="d in ['Su','Mo','Tu','We','Th','Fr','Sa']" :key="d"><div class="bt-cal-dow" x-text="d"></div></template>
    </div>
    <div class="bt-cal-grid">
      <template x-for="(day, i) in days" :key="i">
        <button type="button" class="bt-cal-day" :class="{ 'is-selected': day.selected, 'is-today': day.today, 'is-blank': day.blank }" :disabled="day.blank" @click="day.blank ? null : pick(day.iso)" x-text="day.d"></button>
      </template>
    </div>
    <div class="mt-2 flex items-center justify-between border-t border-slate-100 pt-2">
      <button type="button" class="bt-link" @click="clear()">Clear</button>
      <button type="button" class="bt-link" @click="goToday()">Today</button>
    </div>
  </div>
</div>
