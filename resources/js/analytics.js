// Ecommerce events in GA4 shape. Always pushed to window.dataLayer; forwarded to
// gtag / Meta Pixel only when their IDs are configured in admin settings.

const PIXEL_EVENTS = {
    view_item: 'ViewContent',
    add_to_cart: 'AddToCart',
    begin_checkout: 'InitiateCheckout',
    purchase: 'Purchase',
};

export function track(event, params) {
    window.dataLayer = window.dataLayer || [];
    window.dataLayer.push({ ecommerce: null });
    window.dataLayer.push({ event, ecommerce: params });

    if (typeof window.gtag === 'function') {
        window.gtag('event', event, params);
    }

    if (typeof window.fbq === 'function' && PIXEL_EVENTS[event]) {
        window.fbq('track', PIXEL_EVENTS[event], {
            value: params.value,
            currency: params.currency,
            content_type: 'product',
            content_ids: (params.items || []).map((item) => String(item.item_id)),
            num_items: (params.items || []).reduce((sum, item) => sum + (item.quantity || 1), 0),
        });
    }
}

function readJson(text) {
    try {
        return JSON.parse(text);
    } catch {
        return null;
    }
}

export function initAnalytics() {
    // Page-level events rendered by the server: <script type="application/json" data-analytics-event="view_item">
    document.querySelectorAll('script[data-analytics-event]').forEach((node) => {
        const params = readJson(node.textContent);
        if (params) track(node.dataset.analyticsEvent, params);
    });

    // Add to cart: forms carry the item as data-analytics-item; quantity comes from the form.
    window.addEventListener('cart:updated', (event) => {
        const form = event.detail?.form;
        const item = form && readJson(form.dataset.analyticsItem || '');
        if (!item) return;

        const { currency, ...product } = item;
        const quantity = Math.max(1, parseInt(new FormData(form).get('quantity'), 10) || 1);
        track('add_to_cart', {
            currency,
            value: Math.round(product.price * quantity * 100) / 100,
            items: [{ ...product, quantity }],
        });
    });
}
