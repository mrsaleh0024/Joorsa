// ui-menu (S03 3.2) — popover menu behavior.
//
// The popover itself is native: Invoker Commands open it, light
// dismiss and Esc close it, focus returns to the trigger. This file
// adds the pieces the platform does not have:
//
//   - aria-expanded sync + focus into the first item on open
//   - viewport-aware positioning below the trigger (start-aligned in
//     RTL, flip up when there is no room, clamped to the viewport)
//   - sheet mode on mobile when the menu holds more than six items
//     (variant=auto): full-width bottom sheet with a tap-to-close scrim
//   - ↑ ↓ Home End navigation between items
//
// CSP build: markup only reads properties and calls bare methods.
// Positioning lives in lib/anchor.js (extracted in S04 and shared
// with ui-select / ui-calendar).

import { anchorPopover, presentSheet } from '../lib/anchor.js';

const SHEET_BREAKPOINT = 768;
const CROWDED_ITEMS = 6;

export default (Alpine) => Alpine.data('uiMenu', () => ({
    open: false,
    sheet: false,

    init() {
        const root = this.$el;
        const list = root.querySelector('[popover]');
        const trigger = root.querySelector('button[command]');
        const scrim = root.querySelector('[data-menu-backdrop]');

        if (list === null) {
            return;
        }

        list.addEventListener('toggle', () => {
            this.open = list.matches(':popover-open');

            if (! this.open) {
                this.sheet = false;

                return;
            }

            this.sheet = this.wantsSheet(list);

            if (this.sheet) {
                presentSheet(list, 'ui-menu--sheet');
            } else {
                list.classList.remove('ui-menu--sheet');
                anchorPopover(trigger, list, { placement: 'bottom' });
            }

            this.focusFirst(list);
        });

        list.addEventListener('keydown', (event) => this.onKeydown(event, list));

        scrim?.addEventListener('click', () => list.hidePopover());
    },

    wantsSheet(list) {
        if (list.hasAttribute('data-force-sheet')) {
            return true;
        }

        const crowded = list.querySelectorAll('[data-menu-item]').length > CROWDED_ITEMS;

        return crowded && window.innerWidth < SHEET_BREAKPOINT;
    },

    items(list) {
        return [...list.querySelectorAll('[data-menu-item]')];
    },

    focusFirst(list) {
        this.items(list)[0]?.focus({ preventScroll: true });
    },

    onKeydown(event, list) {
        const items = this.items(list);
        const index = items.indexOf(document.activeElement);

        let next = null;

        if (event.key === 'ArrowDown') {
            next = items[(index + 1 + items.length) % items.length];
        } else if (event.key === 'ArrowUp') {
            next = items[(index - 1 + items.length) % items.length];
        } else if (event.key === 'Home') {
            next = items[0];
        } else if (event.key === 'End') {
            next = items[items.length - 1];
        }

        if (next !== null && next !== undefined) {
            event.preventDefault();
            next.focus({ preventScroll: true });
        }
    },
}));
