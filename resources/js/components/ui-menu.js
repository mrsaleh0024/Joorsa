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

const SHEET_BREAKPOINT = 768;
const CROWDED_ITEMS = 6;
const VIEWPORT_MARGIN = 8;
const GAP = 8;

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
                list.classList.add('ui-menu--sheet');
                list.style.left = '';
                list.style.top = '';
            } else {
                list.classList.remove('ui-menu--sheet');
                this.position(trigger, list);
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

    // Positioning contract: ≤ 60 lines, below the trigger, aligned to
    // the start edge (RTL ⇒ right edges match), flip up when the
    // viewport below is too short, never overflow the viewport.
    position(trigger, list) {
        if (trigger === null) {
            return;
        }

        const viewport = {
            width: window.innerWidth,
            height: window.innerHeight,
        };

        const triggerBox = trigger.getBoundingClientRect();

        // Reset any previous coordinates before measuring.
        list.style.left = '0px';
        list.style.top = '0px';

        const size = { width: list.offsetWidth, height: list.offsetHeight };

        // 1) below the trigger; flip up when there is no room.
        let top = triggerBox.bottom + GAP;

        const flipsUp = top + size.height > viewport.height - VIEWPORT_MARGIN
            && triggerBox.top - GAP - size.height >= VIEWPORT_MARGIN;

        if (flipsUp) {
            top = triggerBox.top - GAP - size.height;
        }

        // 2) start-aligned: right edges match in RTL, left edges in LTR.
        const rtl = getComputedStyle(document.documentElement).direction === 'rtl';

        let left = rtl ? triggerBox.right - size.width : triggerBox.left;

        // 3) clamp into the viewport.
        left = Math.min(Math.max(left, VIEWPORT_MARGIN), Math.max(VIEWPORT_MARGIN, viewport.width - size.width - VIEWPORT_MARGIN));
        top = Math.min(Math.max(top, VIEWPORT_MARGIN), Math.max(VIEWPORT_MARGIN, viewport.height - size.height - VIEWPORT_MARGIN));

        list.style.left = `${Math.round(left)}px`;
        list.style.top = `${Math.round(top)}px`;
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
