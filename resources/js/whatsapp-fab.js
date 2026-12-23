// The WhatsApp button must never cover Add to cart or checkout buttons.
// It hides while it overlaps any [data-fab-avoid] element that is on screen.

const GAP = 8;

function overlaps(a, b) {
    return a.left - GAP < b.right && a.right + GAP > b.left && a.top - GAP < b.bottom && a.bottom + GAP > b.top;
}

export function initWhatsappFab() {
    const fab = document.querySelector('[data-whatsapp-fab]');
    if (!fab) return;

    let queued = false;

    const check = () => {
        queued = false;
        const fabRect = fab.getBoundingClientRect();
        const covering = [...document.querySelectorAll('[data-fab-avoid]')].some((element) => {
            if (element.closest('[inert]')) return false;
            const rect = element.getBoundingClientRect();
            return rect.width > 0 && overlaps(fabRect, rect);
        });

        fab.toggleAttribute('data-covering', covering);
        fab.toggleAttribute('inert', covering);
        if (covering) fab.setAttribute('aria-hidden', 'true');
        else fab.removeAttribute('aria-hidden');
    };

    const queue = () => {
        if (!queued) {
            queued = true;
            window.requestAnimationFrame(check);
        }
    };

    window.addEventListener('scroll', queue, { passive: true });
    window.addEventListener('resize', queue);
    window.addEventListener('fab:check', queue);
    fab.addEventListener('transitionend', queue);
    queue();
}
