import './bootstrap';

import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import { initQuickAdd } from './quick-add';

window.Alpine = Alpine;

Alpine.plugin(focus);
Alpine.start();

initQuickAdd();
