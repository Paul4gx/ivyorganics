import './bootstrap';

import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import { initQuickAdd } from './quick-add';
import { initCartDrawer } from './cart-drawer';
import { initStickyBuy } from './sticky-buy';
import { initWhatsappFab } from './whatsapp-fab';

window.Alpine = Alpine;

Alpine.plugin(focus);
Alpine.start();

initQuickAdd();
initCartDrawer();
initStickyBuy();
initWhatsappFab();
