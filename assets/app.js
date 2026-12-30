/* BirrTrack front-end helpers: custom emerald select + calendar (Alpine.js). */
(function () {
  'use strict';

  document.addEventListener('alpine:init', function () {
    window.Alpine.data('btSelect', function () {
      return {
        ready: false,
        open: false,
        value: '',
        options: [],

        init: function () {
          this.refresh();
          var self = this;
          this.$refs.select.addEventListener('change', function () {
            self.value = self.$refs.select.value;
            self.refresh();
          });
          this.ready = true;
        },

        refresh: function () {
          this.value = this.$refs.select.value;
          var out = [];
          var opts = this.$refs.select.options;
          for (var i = 0; i < opts.length; i++) {
            var g = (opts[i].parentElement && opts[i].parentElement.tagName === 'OPTGROUP') ? opts[i].parentElement.label : '';
            out.push({ value: opts[i].value, label: opts[i].textContent.trim(), group: g });
          }
          this.options = out;
        },

        get label() {
          for (var i = 0; i < this.options.length; i++) {
            if (this.options[i].value === this.value) {
              return this.options[i].label;
            }
          }
          return '';
        },

        choose: function (v) {
          this.value = v;
          this.$refs.select.value = v;
          this.$refs.select.dispatchEvent(new Event('change', { bubbles: true }));
          this.open = false;
        }
      };
    });

    window.Alpine.data('btDate', function () {
      return {
        ready: false,
        open: false,
        value: '',
        time: '00:00',
        y: 0,
        m: 0,

        init: function () {
          var now = new Date();
          this.y = now.getFullYear();
          this.m = now.getMonth();
          this.value = this.$refs.input.value || '';
          this.syncTimeFromValue();
          this.setViewFromValue();
          var self = this;
          this.$refs.input.addEventListener('change', function () {
            self.value = self.$refs.input.value || '';
            self.syncTimeFromValue();
            self.setViewFromValue();
          });
          this.ready = true;
        },

        get isDateTime() {
          return !!(this.$refs && this.$refs.input && this.$refs.input.type === 'datetime-local');
        },

        syncTimeFromValue: function () {
          if (this.value && this.value.indexOf('T') !== -1) {
            this.time = (this.value.split('T')[1] || '00:00').slice(0, 5);
          } else if (this.isDateTime) {
            this.time = '00:00';
          }
        },

        pad: function (n) {
          return (n < 10 ? '0' : '') + n;
        },

        setViewFromValue: function () {
          var v = (this.value || '').split('T')[0];
          if (/^\d{4}-\d{2}-\d{2}$/.test(v)) {
            var parts = v.split('-');
            this.y = parseInt(parts[0], 10);
            this.m = parseInt(parts[1], 10) - 1;
          }
        },

        iso: function (d) {
          return this.y + '-' + this.pad(this.m + 1) + '-' + this.pad(d);
        },

        todayIso: function () {
          var t = new Date();
          return t.getFullYear() + '-' + this.pad(t.getMonth() + 1) + '-' + this.pad(t.getDate());
        },

        get label() {
          var v = (this.value || '').split('T')[0];
          if (!/^\d{4}-\d{2}-\d{2}$/.test(v)) {
            return 'Select date';
          }
          var parts = v.split('-');
          var d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1, parseInt(parts[2], 10));
          var s = d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
          if (this.isDateTime && (this.value || '').indexOf('T') !== -1) {
            s += ' ' + (this.value.split('T')[1] || '').slice(0, 5);
          }
          return s;
        },

        updateTime: function () {
          if (!this.value) return;
          var datePart = this.value.split('T')[0];
          if (!/^\d{4}-\d{2}-\d{2}$/.test(datePart)) return;
          this.value = datePart + 'T' + (this.time || '00:00');
          this.$refs.input.value = this.value;
        },

        get monthLabel() {
          var d = new Date(this.y, this.m, 1);
          return d.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
        },

        get days() {
          var first = new Date(this.y, this.m, 1).getDay();
          var total = new Date(this.y, this.m + 1, 0).getDate();
          var today = this.todayIso();
          var out = [];
          for (var i = 0; i < first; i++) {
            out.push({ blank: true, d: '', iso: '', today: false, selected: false });
          }
          for (var d = 1; d <= total; d++) {
            var iso = this.iso(d);
            out.push({ blank: false, d: d, iso: iso, today: iso === today, selected: iso === (this.value || '').split('T')[0] });
          }
          return out;
        },

        prev: function () {
          if (this.m === 0) {
            this.m = 11;
            this.y = this.y - 1;
          } else {
            this.m = this.m - 1;
          }
        },

        next: function () {
          if (this.m === 11) {
            this.m = 0;
            this.y = this.y + 1;
          } else {
            this.m = this.m + 1;
          }
        },

        pick: function (iso) {
          var t = this.isDateTime ? (this.time || '00:00') : '';
          this.value = t ? (iso + 'T' + t) : iso;
          this.$refs.input.value = this.value;
          this.setViewFromValue();
          this.$refs.input.dispatchEvent(new Event('change', { bubbles: true }));
          this.open = false;
        },

        clear: function () {
          this.value = '';
          this.time = '00:00';
          this.$refs.input.value = '';
          this.$refs.input.dispatchEvent(new Event('change', { bubbles: true }));
          this.open = false;
        },

        goToday: function () {
          var iso = this.todayIso();
          var parts = iso.split('-');
          this.y = parseInt(parts[0], 10);
          this.m = parseInt(parts[1], 10) - 1;
          this.pick(iso);
        }
      };
    });
  });

  window.addEventListener('DOMContentLoaded', function () {
    if (window.lucide && typeof window.lucide.createIcons === 'function') {
      window.lucide.createIcons();
    }
  });
})();