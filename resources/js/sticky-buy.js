// Mobile product pages: show a bottom Add to cart bar once the main button
// scrolls out of view, and lift the WhatsApp button above it.

export function initStickyBuy() {
    const bar = document.querySelector('[data-sticky-buy]');
    const target = document.querySelector('[data-sticky-buy-target]');
    if (!bar || !target) return;

    let visible = null;
    let queued = false;

    const update = () => {
        queued = false;
        const next = target.getBoundingClientRect().bottom < 0;
        const shown = next && getComputedStyle(bar).display !== 'none';

        if (next !== visible) {
            visible = next;
            bar.toggleAttribute('data-visible', next);
            bar.toggleAttribute('inert', !next);
        }

        document.documentElement.style.setProperty('--fab-offset', shown ? `${bar.offsetHeight}px` : '0px');
        window.dispatchEvent(new Event('fab:check'));
    };

    const queue = () => {
        if (!queued) {
            queued = true;
            window.requestAnimationFrame(update);
        }
    };

    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue);
    update();
}
