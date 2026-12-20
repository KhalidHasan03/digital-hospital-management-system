import './bootstrap';
import './charts';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
    Alpine.store('shell', {
        sidebarOpen: false,
        sidebarCollapsed: localStorage.getItem('hms.sidebarCollapsed') === '1',
        toggleSidebar() {
            if (window.innerWidth < 1024) {
                this.sidebarOpen = !this.sidebarOpen;
                return;
            }
            this.sidebarCollapsed = !this.sidebarCollapsed;
            localStorage.setItem('hms.sidebarCollapsed', this.sidebarCollapsed ? '1' : '0');
        },
        closeMobile() {
            this.sidebarOpen = false;
        },
    });
});

Alpine.start();

document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || event.defaultPrevented || form.method.toLowerCase() === 'get') return;

    if (form.dataset.submitting === 'true') {
        event.preventDefault();
        return;
    }

    form.dataset.submitting = 'true';
    form.setAttribute('aria-busy', 'true');
    form.querySelectorAll('button:not([type]), button[type="submit"]').forEach((button) => button.setAttribute('aria-busy', 'true'));
});

window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
        delete form.dataset.submitting;
        form.removeAttribute('aria-busy');
        form.querySelectorAll('button[aria-busy="true"]').forEach((button) => button.removeAttribute('aria-busy'));
    });
});
