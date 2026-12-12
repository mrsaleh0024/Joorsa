// Global tooltip (S03 3.2) — one shared popover=manual element.
//
// Anything carrying [data-tooltip] (ui.icon-button fills it from its
// label) gets a tooltip on pointer-fine devices only: hover with a
// 400ms delay, or keyboard focus via :focus-visible. Hidden on Esc,
// blur, pointer-out, scroll and resize; never rendered for touch
// input. Positioning is fixed (top layer): above the target, flipped
// below without room, clamped horizontally. The title attribute stays
// forbidden everywhere.

const SHOW_DELAY = 400;
const GAP = 8;
const MARGIN = 8;

let tip = null;
let current = null;
let timer = 0;

function pointerFine() {
    return window.matchMedia('(pointer: fine)').matches;
}

function ensureTip() {
    if (tip !== null) {
        return;
    }

    // Prefer the host rendered by <x-ui.tooltip-host /> (S04); the
    // JS-created element stays as a safety net for markup without it.
    tip = document.getElementById('ui-tooltip');

    if (tip === null) {
        tip = document.createElement('div');
        tip.className = 'ui-tooltip';
        tip.setAttribute('popover', 'manual');
        tip.setAttribute('role', 'tooltip');
        document.body.appendChild(tip);
    }
}

function show(target) {
    ensureTip();
    current = target;
    tip.textContent = target.dataset.tooltip ?? '';
    tip.showPopover();
    position(target);
}

function position(target) {
    const box = target.getBoundingClientRect();

    tip.style.left = '0px';
    tip.style.top = '0px';

    const size = { width: tip.offsetWidth, height: tip.offsetHeight };
    const viewport = window.innerWidth;

    let left = box.left + box.width / 2 - size.width / 2;
    left = Math.min(Math.max(left, MARGIN), Math.max(MARGIN, viewport - size.width - MARGIN));

    // Above the target; flip below when the space above is too short.
    let top = box.top - size.height - GAP;

    if (top < MARGIN) {
        top = box.bottom + GAP;
    }

    tip.style.left = `${Math.round(left)}px`;
    tip.style.top = `${Math.round(top)}px`;
}

function hide() {
    window.clearTimeout(timer);
    timer = 0;

    if (tip !== null && tip.matches(':popover-open')) {
        tip.hidePopover();
    }

    current = null;
}

function install() {
    document.addEventListener('pointerover', (event) => {
        if (! pointerFine() || event.pointerType === 'touch') {
            return;
        }

        const target = event.target instanceof Element ? event.target.closest('[data-tooltip]') : null;

        if (target === null || target === current) {
            return;
        }

        window.clearTimeout(timer);
        timer = window.setTimeout(() => show(target), SHOW_DELAY);
    });

    document.addEventListener('pointerout', (event) => {
        const target = event.target instanceof Element ? event.target.closest('[data-tooltip]') : null;

        if (target === null || target !== current) {
            return;
        }

        if (event.relatedTarget instanceof Node && target.contains(event.relatedTarget)) {
            return; // still inside the same control
        }

        hide();
    });

    document.addEventListener('focusin', (event) => {
        if (! pointerFine()) {
            return;
        }

        const target = event.target instanceof Element ? event.target.closest('[data-tooltip]') : null;

        if (target === null) {
            return;
        }

        // Keyboard focus only — :focus-visible settles right after focus.
        window.requestAnimationFrame(() => {
            if (target.matches(':focus-visible')) {
                show(target);
            }
        });
    });

    document.addEventListener('focusout', hide);

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            hide();
        }
    });

    window.addEventListener('scroll', hide, { passive: true });
    window.addEventListener('resize', hide, { passive: true });
}

export default () => {
    install();
};
