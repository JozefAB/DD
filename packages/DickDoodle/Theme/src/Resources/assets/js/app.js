import.meta.glob(['../images/**']);

import '../../../../../../Webkul/Shop/src/Resources/assets/js/app.js';

app.directive('dd-dialog', {
    updated(element, binding) {
        if (binding.value === binding.oldValue) return;

        if (binding.value) {
            element.returnFocus = document.activeElement;
            element.trapFocus = (event) => {
                if (event.key !== 'Tab') return;
                const items = [...element.querySelectorAll('a[href], button, input, select, textarea, [tabindex="0"]')].filter(item => !item.disabled && item.getClientRects().length);
                const first = items[0];
                const last = items.at(-1);
                if (!first) { event.preventDefault(); return; }
                if (event.shiftKey && (document.activeElement === first || document.activeElement === element)) { event.preventDefault(); last.focus(); }
                else if (!event.shiftKey && (document.activeElement === last || document.activeElement === element)) { event.preventDefault(); first.focus(); }
            };
            element.addEventListener('keydown', element.trapFocus);
            requestAnimationFrame(() => element.focus());
        } else {
            element.removeEventListener('keydown', element.trapFocus);
            element.returnFocus?.focus();
            if ([...document.querySelectorAll('.dd-drawer-overlay')].some(panel => panel.getClientRects().length)) document.body.style.overflow = 'hidden';
        }
    },
    unmounted(element) { element.removeEventListener('keydown', element.trapFocus); },
});

document.addEventListener('DOMContentLoaded', () => {
    const menu = document.querySelector('.dd-site-menu');
    const desktop = window.matchMedia('(min-width: 768px)');
    const updateMenu = () => { if (menu) menu.open = desktop.matches; };

    updateMenu();
    desktop.addEventListener('change', updateMenu);
});
