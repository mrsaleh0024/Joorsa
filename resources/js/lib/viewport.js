// Viewport helper (S04 section 4.5 rule 4).
//
// Tracks the on-screen keyboard through visualViewport and exposes:
//
//   - CSS variable --kb-inset on <html> (the keyboard height in px)
//   - class kb-open on <html> once a keyboard is up (threshold 120px
//     so URL-bar shrink never triggers it)
//
// Layouts use these to hide the tab bar and pin the sticky action bar
// above the keyboard. keyboardInset() also feeds ui-form's
// scroll-margin so the focused field never hides under sticky chrome.

const KB_THRESHOLD = 120;

let installed = false;
let lastInset = 0;

export function keyboardInset() {
    return lastInset;
}

function apply() {
    const viewport = window.visualViewport;

    if (viewport === null || viewport === undefined) {
        return;
    }

    const inset = Math.max(0, Math.round(window.innerHeight - viewport.height - viewport.offsetTop));

    lastInset = inset;

    const open = inset > KB_THRESHOLD;

    document.documentElement.style.setProperty('--kb-inset', `${inset}px`);
    document.documentElement.classList.toggle('kb-open', open);
}

export function installViewportHelper() {
    if (installed || window.visualViewport === undefined || window.visualViewport === null) {
        return;
    }

    installed = true;

    window.visualViewport.addEventListener('resize', apply, { passive: true });
    window.visualViewport.addEventListener('scroll', apply, { passive: true });

    apply();
}
