// Viewport-aware popover anchoring (S04 section 4.2).
//
// Extracted from the S03 menu so select/calendar reuse it: places a
// top-layer popover element below (or above) its trigger, aligned to
// the trigger's START edge (right edge in RTL), flipping vertically
// when there is no room and clamped inside the viewport so nothing
// sticks out.
//
// presentSheet() switches a popover to the bottom-sheet presentation
// (the S03 menu pattern: the same top-layer element, styled as a
// sheet) and clearSheet() switches it back to anchored placement.

const GAP = 8;
const VIEWPORT_MARGIN = 8;

export function anchorPopover(trigger, popover, { placement = 'bottom', gap = GAP, margin = VIEWPORT_MARGIN } = {}) {
    if (trigger === null || popover === null) {
        return;
    }

    const viewport = {
        width: window.innerWidth,
        height: window.innerHeight,
    };

    const triggerBox = trigger.getBoundingClientRect();

    // Reset coordinates AND the UA popover geometry (inset: 0 +
    // margin: auto would otherwise pin the popover: in RTL the
    // over-constrained `right` wins over `left`).
    popover.style.left = '0px';
    popover.style.top = '0px';
    popover.style.right = 'auto';
    popover.style.bottom = 'auto';
    popover.style.margin = '0';

    const size = { width: popover.offsetWidth, height: popover.offsetHeight };

    // 1) requested side; flip when it does not fit and the other side
    //    has more room.
    let top = placement === 'top'
        ? triggerBox.top - gap - size.height
        : triggerBox.bottom + gap;

    const flips = placement === 'bottom'
        ? top + size.height > viewport.height - margin && triggerBox.top - gap - size.height >= margin
        : top < margin && triggerBox.bottom + gap + size.height <= viewport.height - margin;

    if (flips) {
        top = placement === 'bottom'
            ? triggerBox.top - gap - size.height
            : triggerBox.bottom + gap;
    }

    // 2) start-aligned: right edges match in RTL, left edges in LTR.
    const rtl = getComputedStyle(document.documentElement).direction === 'rtl';

    let left = rtl ? triggerBox.right - size.width : triggerBox.left;

    // 3) clamp into the viewport.
    left = Math.min(Math.max(left, margin), Math.max(margin, viewport.width - size.width - margin));
    top = Math.min(Math.max(top, margin), Math.max(margin, viewport.height - size.height - margin));

    popover.style.left = `${Math.round(left)}px`;
    popover.style.top = `${Math.round(top)}px`;
}

/**
 * Switch a popover to the bottom-sheet presentation: adds `klass`
 * (whose CSS pins it to the bottom edge) and clears the anchored
 * coordinates.
 */
export function presentSheet(popover, klass) {
    if (popover === null) {
        return;
    }

    popover.classList.add(klass);
    popover.style.left = '';
    popover.style.top = '';
}

/**
 * Switch back to anchored placement (removes the sheet class).
 */
export function clearSheet(popover, klass) {
    popover?.classList.remove(klass);
}
