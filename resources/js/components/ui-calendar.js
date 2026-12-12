// ui-calendar (S04 section 4.3) — Jalali date picker.
//
//   - the hidden input always carries a Gregorian YYYY-MM-DD; the
//     trigger shows «۱۶ آذر ۱۴۰۵» with Persian digits; never
//     <input type=date>
//   - surfaces: anchored popover on desktop, bottom sheet on mobile
//     (same pattern as ui-select); Esc/light dismiss native
//   - grid: 7 columns, weeks start Saturday, headers «ش ی د س چ پ ج»
//     from lang; Friday marked with weight + a dot (never color
//     alone); today boxed with aria-current=date; the selected day is
//     filled with the action color + weight 700
//   - navigation: month prev/next buttons; tapping the month/year
//     title opens the 12-month view, then the ±10-year window
//   - keyboard on the grid (one day tabindex=0): in RTL ← is the NEXT
//     day, → the previous; ↑ ↓ move by a week; PageUp/PageDown by a
//     month; Home/End jump to the week edges; Enter selects; Esc and
//     Tab close (native)
//   - shortcuts (data-shortcuts="today,tomorrow,plus7") pick and close
//   - min/max (Gregorian) make out-of-range days aria-disabled and
//     unselectable; the initial view lands on a valid month
//   - texts come only from lang through <x-head.i18n>

import { toJalali, toGregorian, monthLength, jalaliWeekday, isLeap, todayTehran } from '../lib/jalali.js';
import { toPersianDigits } from '../lib/persian.js';
import { t } from '../lib/i18n.js';
import { anchorPopover, presentSheet } from '../lib/anchor.js';

const MOBILE = '(max-width: 767px), (pointer: coarse)';
const SHEET_CLASS = 'ui-calendar--sheet';

function toList(value) {
    return Array.isArray(value)
        ? value.map((item) => String(item).trim())
        : String(value).split('،').map((item) => item.trim());
}

function months() {
    return toList(t('ui.calendar.months'));
}

function weekdays() {
    return toList(t('ui.calendar.weekdays'));
}

function weekdaysShort() {
    return toList(t('ui.calendar.weekdays_short'));
}

export default (Alpine) => Alpine.data('uiCalendar', () => ({
    value: '',
    viewJy: 0,
    viewJm: 0,
    mode: 'days', // days | months | years
    yearWindow: 0,
    open: false,
    elements: {},

    init() {
        const root = this.$el;

        this.elements = {
            root,
            hidden: root.querySelector('[data-calendar-value]'),
            trigger: root.querySelector('[data-calendar-trigger]'),
            label: root.querySelector('[data-calendar-label]'),
            clear: root.querySelector('[data-calendar-clear]'),
            popover: root.querySelector('[data-calendar-popover]'),
            scrim: root.querySelector('[data-calendar-scrim]'),
            title: root.querySelector('[data-calendar-title]'),
            prev: root.querySelector('[data-calendar-prev]'),
            next: root.querySelector('[data-calendar-next]'),
            header: root.querySelector('[data-calendar-header]'),
            body: root.querySelector('[data-calendar-body]'),
            shortcuts: root.querySelector('[data-calendar-shortcuts]'),
        };

        if (this.elements.trigger === null || this.elements.popover === null) {
            return;
        }

        this.min = root.dataset.min ?? '';
        this.max = root.dataset.max ?? '';

        this.value = this.elements.hidden?.value ?? '';

        // Initial view: the selected month when set, else today
        // (Tehran timezone), else the first valid month in range.
        const today = toJalali(todayTehran().y, todayTehran().m, todayTehran().d);
        const selected = this.valueJalali();

        this.viewJy = selected?.jy ?? today.jy;
        this.viewJm = selected?.jm ?? today.jm;

        if (!this.monthInRange(this.viewJy, this.viewJm)) {
            this.moveToFirstValidMonth();
        }

        this.syncLabel();
        this.renderShortcuts();
        this.wire();
    },

    // -----------------------------------------------------------------
    // Value helpers
    // -----------------------------------------------------------------

    valueJalali() {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(this.value)) {
            return null;
        }

        const [y, m, d] = this.value.split('-').map(Number);

        return toJalali(y, m, d);
    },

    dayKey(jy, jm, jd) {
        const g = toGregorian(jy, jm, jd);

        return `${g.y}-${String(g.m).padStart(2, '0')}-${String(g.d).padStart(2, '0')}`;
    },

    inRange(jy, jm, jd) {
        const key = this.dayKey(jy, jm, jd);

        return (this.min === '' || key >= this.min) && (this.max === '' || key <= this.max);
    },

    monthInRange(jy, jm) {
        const start = this.dayKey(jy, jm, 1);

        return (this.min === '' || start > this.min) && (this.max === '' || this.dayKey(jy, jm, monthLength(jy, jm)) < this.max)
            ? true
            : (this.min !== '' && start <= this.min && this.dayKey(jy, jm, monthLength(jy, jm)) >= this.min)
              || (this.max !== '' && start <= this.max && this.dayKey(jy, jm, monthLength(jy, jm)) >= this.max);
    },

    moveToFirstValidMonth() {
        const today = toJalali(todayTehran().y, todayTehran().m, todayTehran().d);

        for (let offset = -240; offset <= 240; offset += 1) {
            const { jy, jm } = this.addMonths(today.jy, today.jm, offset);

            if (this.monthInRange(jy, jm)) {
                this.viewJy = jy;
                this.viewJm = jm;

                return;
            }
        }
    },

    addMonths(jy, jm, delta) {
        const total = jy * 12 + (jm - 1) + delta;

        return { jy: Math.floor(total / 12), jm: ((total % 12) + 12) % 12 + 1 };
    },

    todayJalali() {
        const today = todayTehran();

        return toJalali(today.y, today.m, today.d);
    },

    formatLabel(jy, jm, jd) {
        return `${toPersianDigits(jd)} ${months()[jm - 1]} ${toPersianDigits(jy)}`;
    },

    syncLabel() {
        const selected = this.valueJalali();

        this.elements.label.textContent = selected !== null
            ? this.formatLabel(selected.jy, selected.jm, selected.jd)
            : (this.elements.root.dataset.placeholder || t('ui.calendar.placeholder'));

        if (this.elements.clear !== null) {
            this.elements.clear.hidden = this.value === '';
        }
    },

    // -----------------------------------------------------------------
    // Rendering
    // -----------------------------------------------------------------

    render() {
        this.renderTitle();

        if (this.mode === 'days') {
            this.renderDays();
        } else if (this.mode === 'months') {
            this.renderMonths();
        } else {
            this.renderYears();
        }
    },

    renderTitle() {
        this.elements.title.textContent = this.mode === 'days'
            ? `${months()[this.viewJm - 1]} ${toPersianDigits(this.viewJy)}`
            : (this.mode === 'months' ? toPersianDigits(this.viewJy) : toPersianDigits(this.yearWindow));
    },

    renderDays() {
        const body = this.elements.body;

        body.replaceChildren();

        // Weekday header (decorative — full names live on the day
        // aria-labels).
        const header = document.createElement('div');
        header.className = 'ui-calendar__weekdays';
        header.setAttribute('aria-hidden', 'true');

        for (const day of weekdaysShort()) {
            const cell = document.createElement('span');
            cell.className = 'ui-calendar__weekday';
            cell.textContent = day;
            header.appendChild(cell);
        }

        body.appendChild(header);

        const grid = document.createElement('div');
        grid.className = 'ui-calendar__grid';
        grid.setAttribute('role', 'grid');
        grid.setAttribute('aria-label', this.elements.title.textContent);
        body.appendChild(grid);

        const length = monthLength(this.viewJy, this.viewJm);
        const firstWeekday = jalaliWeekday(this.viewJy, this.viewJm, 1);
        const today = this.todayJalali();
        const selected = this.valueJalali();

        // The focusable day: selected → today → the first selectable.
        let anchorDay = 1;

        if (selected?.jy === this.viewJy && selected.jm === this.viewJm) {
            anchorDay = selected.jd;
        } else if (today.jy === this.viewJy && today.jm === this.viewJm) {
            anchorDay = today.jd;
        }

        const cells = [];

        for (let day = 0; day < firstWeekday; day += 1) {
            cells.push(null);
        }

        for (let day = 1; day <= length; day += 1) {
            cells.push(day);
        }

        while (cells.length % 7 !== 0) {
            cells.push(null);
        }

        for (let week = 0; week < cells.length / 7; week += 1) {
            const row = document.createElement('div');
            row.className = 'ui-calendar__row';
            row.setAttribute('role', 'row');
            grid.appendChild(row);

            for (let day of cells.slice(week * 7, week * 7 + 7)) {
                const cell = document.createElement('div');
                cell.className = 'ui-calendar__cell';
                cell.setAttribute('role', 'gridcell');
                row.appendChild(cell);

                if (day === null) {
                    cell.classList.add('ui-calendar__cell--empty');
                    cell.setAttribute('aria-hidden', 'true');

                    continue;
                }

                // eslint-disable-next-line no-underscore-dangle
                const _day = day;

                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'ui-calendar__day';
                button.dataset.day = String(_day);
                button.tabIndex = _day === anchorDay ? 0 : -1;
                button.setAttribute('aria-label', `${weekdays()[jalaliWeekday(this.viewJy, this.viewJm, _day)]} ${this.formatLabel(this.viewJy, this.viewJm, _day)}`);

                const disabled = !this.inRange(this.viewJy, this.viewJm, _day);

                if (disabled) {
                    button.setAttribute('aria-disabled', 'true');
                    button.classList.add('ui-calendar__day--disabled');
                }

                if (today.jy === this.viewJy && today.jm === this.viewJm && today.jd === _day) {
                    button.setAttribute('aria-current', 'date');
                    button.classList.add('ui-calendar__day--today');
                }

                if (selected?.jy === this.viewJy && selected?.jm === this.viewJm && selected.jd === _day) {
                    button.classList.add('ui-calendar__day--selected');
                }

                // Friday (last column): weight + a dot, never color only.
                if (jalaliWeekday(this.viewJy, this.viewJm, _day) === 6) {
                    button.classList.add('ui-calendar__day--friday');
                }

                const number = document.createElement('span');
                number.textContent = toPersianDigits(_day);
                button.appendChild(number);

                button.addEventListener('click', () => {
                    if (disabled) {
                        return;
                    }

                    this.pick(this.viewJy, this.viewJm, _day);
                });

                cell.appendChild(button);
            }
        }
    },

    renderMonths() {
        const body = this.elements.body;

        body.replaceChildren();

        const grid = document.createElement('div');
        grid.className = 'ui-calendar__months';
        grid.setAttribute('role', 'listbox');
        grid.setAttribute('aria-label', t('ui.calendar.choose_month'));
        body.appendChild(grid);

        months().forEach((month, index) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `ui-calendar__month${index + 1 === this.viewJm ? ' ui-calendar__month--selected' : ''}`;
            button.setAttribute('role', 'option');
            button.setAttribute('aria-selected', index + 1 === this.viewJm ? 'true' : 'false');
            button.textContent = month;

            button.addEventListener('click', () => {
                this.viewJm = index + 1;
                this.mode = 'days';
                this.render();
            });

            grid.appendChild(button);
        });
    },

    renderYears() {
        const body = this.elements.body;

        body.replaceChildren();

        const grid = document.createElement('div');
        grid.className = 'ui-calendar__months';
        grid.setAttribute('role', 'listbox');
        grid.setAttribute('aria-label', t('ui.calendar.choose_year'));
        body.appendChild(grid);

        for (let jy = this.yearWindow - 10; jy <= this.yearWindow + 10; jy += 1) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = `ui-calendar__month${jy === this.viewJy ? ' ui-calendar__month--selected' : ''}`;
            button.setAttribute('role', 'option');
            button.setAttribute('aria-selected', jy === this.viewJy ? 'true' : 'false');
            button.textContent = toPersianDigits(jy);

            button.addEventListener('click', () => {
                this.viewJy = jy;
                this.mode = 'months';
                this.render();
            });

            grid.appendChild(button);
        }
    },

    renderShortcuts() {
        const wrap = this.elements.shortcuts;

        if (wrap === null) {
            return;
        }

        const shortcuts = (this.elements.root.dataset.shortcuts ?? '').split(',').filter((item) => item !== '');
        const today = this.todayJalali();

        wrap.replaceChildren();

        for (const shortcut of shortcuts) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'ui-calendar__shortcut';

            let target = null;

            if (shortcut === 'today') {
                button.textContent = t('ui.calendar.today');
                target = today;
            } else if (shortcut === 'tomorrow') {
                button.textContent = t('ui.calendar.tomorrow');
                target = this.shiftDay(today, 1);
            } else if (shortcut === 'plus7') {
                button.textContent = t('ui.calendar.plus7');
                target = this.shiftDay(today, 7);
            }

            if (target === null) {
                continue;
            }

            button.addEventListener('click', () => this.pick(target.jy, target.jm, target.jd));

            wrap.appendChild(button);
        }
    },

    shiftDay(jalali, delta) {
        const g = toGregorian(jalali.jy, jalali.jm, jalali.jd);
        const date = new Date(Date.UTC(g.y, g.m - 1, g.d + delta));

        return toJalali(date.getUTCFullYear(), date.getUTCMonth() + 1, date.getUTCDate());
    },

    // -----------------------------------------------------------------
    // Selection
    // -----------------------------------------------------------------

    pick(jy, jm, jd) {
        this.value = this.dayKey(jy, jm, jd);
        this.viewJy = jy;
        this.viewJm = jm;
        this.mode = 'days';

        if (this.elements.hidden !== null) {
            this.elements.hidden.value = this.value;
            this.elements.hidden.dispatchEvent(new Event('input', { bubbles: true }));
            this.elements.hidden.dispatchEvent(new Event('change', { bubbles: true }));
        }

        this.syncLabel();
        this.elements.popover.hidePopover();
    },

    clear() {
        this.value = '';

        if (this.elements.hidden !== null) {
            this.elements.hidden.value = '';
            this.elements.hidden.dispatchEvent(new Event('input', { bubbles: true }));
            this.elements.hidden.dispatchEvent(new Event('change', { bubbles: true }));
        }

        this.syncLabel();
        this.elements.trigger.focus({ preventScroll: true });
    },

    // -----------------------------------------------------------------
    // Open / close
    // -----------------------------------------------------------------

    toggleSurface() {
        if (this.elements.popover.matches(':popover-open')) {
            this.elements.popover.hidePopover();

            return;
        }

        this.mode = 'days';
        this.render();
        this.elements.popover.showPopover();

        if (window.matchMedia(MOBILE).matches) {
            presentSheet(this.elements.popover, SHEET_CLASS);
        } else {
            this.elements.popover.classList.remove(SHEET_CLASS);

            // After showPopover(): the element is :popover-open and
            // measurable (offsetWidth is 0 while display:none).
            anchorPopover(this.elements.trigger, this.elements.popover, { placement: 'bottom' });
        }
    },

    // -----------------------------------------------------------------
    // Keyboard (grid)
    // -----------------------------------------------------------------

    focusDay() {
        this.elements.body.querySelector('.ui-calendar__day:not([aria-disabled])')?.focus({ preventScroll: true });
    },

    currentDay() {
        const focused = this.elements.body.querySelector('.ui-calendar__day:focus') ?? this.elements.body.querySelector('.ui-calendar__day[tabindex="0"]');

        const day = Number(focused?.dataset.day ?? 1);

        return { jy: this.viewJy, jm: this.viewJm, jd: day };
    },

    moveFocus(deltaDays) {
        const current = this.currentDay();
        const target = this.shiftDay(current, deltaDays);

        // Crossing a month boundary moves the view.
        if (target.jy !== this.viewJy || target.jm !== this.viewJm) {
            this.viewJy = target.jy;
            this.viewJm = target.jm;
            this.render();

            const button = [...this.elements.body.querySelectorAll('.ui-calendar__day')]
                .find((day) => day.dataset.day === String(target.jd));

            if (button !== undefined) {
                this.elements.body.querySelectorAll('.ui-calendar__day').forEach((day) => {
                    day.tabIndex = -1;
                });
                button.tabIndex = 0;
                button.focus({ preventScroll: true });
            }

            return;
        }

        const button = [...this.elements.body.querySelectorAll('.ui-calendar__day')]
            .find((day) => day.dataset.day === String(target.jd));

        if (button === undefined || button.getAttribute('aria-disabled') === 'true') {
            return;
        }

        this.elements.body.querySelectorAll('.ui-calendar__day').forEach((day) => {
            day.tabIndex = -1;
        });
        button.tabIndex = 0;
        button.focus({ preventScroll: true });
    },

    onKeydown(event) {
        if (this.mode !== 'days' || !this.open) {
            return;
        }

        const rtl = getComputedStyle(document.documentElement).direction === 'rtl';

        switch (event.key) {
            case 'ArrowLeft':
                event.preventDefault();
                this.moveFocus(rtl ? 1 : -1);
                break;

            case 'ArrowRight':
                event.preventDefault();
                this.moveFocus(rtl ? -1 : 1);
                break;

            case 'ArrowUp':
                event.preventDefault();
                this.moveFocus(-7);
                break;

            case 'ArrowDown':
                event.preventDefault();
                this.moveFocus(7);
                break;

            case 'PageUp': {
                event.preventDefault();

                const shifted = this.addMonths(this.viewJy, this.viewJm, -1);
                this.viewJy = shifted.jy;
                this.viewJm = shifted.jm;
                this.render();
                this.focusDay();
                break;
            }

            case 'PageDown': {
                event.preventDefault();

                const shifted = this.addMonths(this.viewJy, this.viewJm, 1);
                this.viewJy = shifted.jy;
                this.viewJm = shifted.jm;
                this.render();
                this.focusDay();
                break;
            }

            case 'Home':
            case 'End': {
                event.preventDefault();

                const current = this.currentDay();
                const weekday = jalaliWeekday(current.jy, current.jm, current.jd);
                const delta = event.key === 'Home' ? -weekday : 6 - weekday;

                this.moveFocus(delta);
                break;
            }

            case 'Enter':
            case ' ':
                event.preventDefault();

                if (event.target.classList?.contains('ui-calendar__day')) {
                    event.target.click();
                }

                break;

            case 'Tab':
                this.elements.popover.hidePopover();
                break;
        }
    },

    // -----------------------------------------------------------------
    // Wiring
    // -----------------------------------------------------------------

    wire() {
        this.elements.trigger.addEventListener('click', () => this.toggleSurface());
        this.elements.trigger.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown' || event.key === 'Enter') {
                event.preventDefault();
                this.toggleSurface();
            }
        });

        this.elements.prev.addEventListener('click', () => {
            if (this.mode === 'days') {
                const shifted = this.addMonths(this.viewJy, this.viewJm, -1);
                this.viewJy = shifted.jy;
                this.viewJm = shifted.jm;
            } else if (this.mode === 'months') {
                this.viewJy -= 1;
            } else {
                this.yearWindow -= 21;
            }

            this.render();
        });

        this.elements.next.addEventListener('click', () => {
            if (this.mode === 'days') {
                const shifted = this.addMonths(this.viewJy, this.viewJm, 1);
                this.viewJy = shifted.jy;
                this.viewJm = shifted.jm;
            } else if (this.mode === 'months') {
                this.viewJy += 1;
            } else {
                this.yearWindow += 21;
            }

            this.render();
        });

        this.elements.title.addEventListener('click', () => {
            if (this.mode === 'days') {
                this.mode = 'months';
            } else if (this.mode === 'months') {
                this.mode = 'years';
                this.yearWindow = this.viewJy;
            } else {
                this.mode = 'days';
            }

            this.render();
        });

        this.elements.popover.addEventListener('keydown', (event) => this.onKeydown(event));
        this.elements.scrim?.addEventListener('click', () => this.elements.popover.hidePopover());
        this.elements.clear?.addEventListener('click', () => this.clear());
        this.elements.body?.addEventListener('click', (event) => {
            if (event.target instanceof Element && event.target.closest('[data-calendar-close]') !== null) {
                this.elements.popover.hidePopover();
            }
        });

        this.elements.popover.addEventListener('toggle', () => {
            if (this.elements.popover.matches(':popover-open')) {
                this.open = true;
                this.elements.trigger.setAttribute('aria-expanded', 'true');
                this.focusDay();
            } else {
                this.open = false;
                this.elements.trigger.setAttribute('aria-expanded', 'false');

                if (document.activeElement === null
                    || document.activeElement === document.body
                    || this.elements.popover.contains(document.activeElement)) {
                    this.elements.trigger.focus({ preventScroll: true });
                }
            }
        });
    },
}));
