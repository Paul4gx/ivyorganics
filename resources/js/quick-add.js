// Progressive enhancement for <form data-quick-add>: without JS the form posts and redirects back.

function announce(message) {
    const region = document.getElementById('cart-status');
    if (region) {
        region.textContent = '';
        window.setTimeout(() => { region.textContent = message; }, 50);
    }
}

function updateCartCount(count) {
    document.querySelectorAll('[data-cart-count]').forEach((badge) => {
        badge.textContent = count;
        badge.hidden = count < 1;
    });
}

export function initQuickAdd() {
    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-quick-add]');
        if (!form) return;

        event.preventDefault();
        const button = form.querySelector('button[type="submit"]');
        const label = form.querySelector('[data-label]');
        const original = label?.textContent;
        if (button.disabled) return;
        button.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: new FormData(form),
            });
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Could not add to cart');

            updateCartCount(data.count);
            if (label) label.textContent = 'Added';
            announce(data.message || 'Added to cart');
            window.dispatchEvent(new CustomEvent('cart:updated', { detail: data }));
        } catch (error) {
            if (label) label.textContent = 'Try again';
            announce('Sorry, we could not add that to your cart. Please try again.');
        } finally {
            window.setTimeout(() => {
                if (label) label.textContent = original;
                button.disabled = false;
            }, 1800);
        }
    });
}
