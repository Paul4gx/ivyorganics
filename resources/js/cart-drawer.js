// Slide-out cart. The body is rendered by the server (GET /cart/drawer) so
// prices always match checkout. Without JS the cart links go to /cart.

import { announce, updateCartCount } from './quick-add';

const OPEN_ON = ['cart', 'checkout'];

function openDrawer() {
    window.dispatchEvent(new CustomEvent('open-drawer', { detail: 'cart' }));
}

export function initCartDrawer() {
    const body = document.getElementById('cart-drawer-body');
    if (!body) return;

    const page = document.body.dataset.page;

    const load = () => {
        body.setAttribute('aria-busy', 'true');
        return fetch(body.dataset.url, { headers: { Accept: 'text/html', 'X-Requested-With': 'XMLHttpRequest' } })
            .then((response) => (response.ok ? response.text() : Promise.reject(response)))
            .then((html) => {
                body.innerHTML = html;
                window.Alpine?.initTree(body);
            })
            .catch(() => {
                body.innerHTML = '<p class="py-6 text-ink-muted">Sorry, we could not load your cart. <a class="underline" href="/cart">Open the cart page</a>.</p>';
            })
            .finally(() => body.removeAttribute('aria-busy'));
    };

    window.addEventListener('open-drawer', (event) => {
        if (event.detail === 'cart') load();
    });

    window.addEventListener('cart:updated', (event) => {
        if (event.detail?.source === 'drawer') {
            if (event.detail.reload) load();
            return;
        }
        if (OPEN_ON.includes(page)) return;
        openDrawer();
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('[data-cart-link]');
        if (!link || OPEN_ON.includes(page) || event.metaKey || event.ctrlKey || event.shiftKey) return;
        event.preventDefault();
        openDrawer();
    });

    body.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-drawer-action]');
        if (!form) return;
        event.preventDefault();

        form.querySelectorAll('button').forEach((button) => { button.disabled = true; });

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error();

            updateCartCount(data.count);
            await load();
            announce(form.dataset.drawerAction === 'remove' ? 'Removed from your cart' : 'Cart updated');
            window.dispatchEvent(new CustomEvent('cart:updated', { detail: { ...data, source: 'drawer' } }));
        } catch (error) {
            announce('Sorry, we could not update your cart. Please try again.');
            form.querySelectorAll('button').forEach((button) => { button.disabled = false; });
        }
    });
}
