(() => {
    'use strict';

    function setupProfile() {
        const title = document.getElementById('ng-ac-details-form');
        const form = document.querySelector('.ng-ac-main form.edit-account');
        if (!title || !form || title.nextElementSibling !== form || !('open' in document.createElement('details'))) return;
        const panel = document.createElement('details');
        const summary = document.createElement('summary');
        panel.className = 'ng-ac-editor';
        title.before(panel);
        panel.append(summary, form);
        summary.append(title);
        panel.open = !!location.hash || !!document.querySelector('.woocommerce-error, .is-error, .woocommerce-invalid, .woocommerce-message');
        document.querySelectorAll('.ng-ac-profile a[href^="#"]').forEach(link => {
            link.addEventListener('click', () => { panel.open = true; });
        });
        form.addEventListener('invalid', () => { panel.open = true; }, true);
    }

    function setupAccountMenu() {
        const dialog = document.getElementById('ng-ac-menu-dialog');
        const nav = document.getElementById('ng-ac-navigation');
        if (!dialog || !nav || typeof dialog.showModal !== 'function') return;

        const mobile = window.matchMedia('(max-width: 849px)');
        const slot = document.createComment('Account navigation');
        nav.before(slot);
        let trigger = null;
        const links = document.querySelectorAll('[data-ng-account-menu]');
        if (!links.length) return;

        links.forEach((link) => {
            link.setAttribute('aria-haspopup', 'dialog');
            link.setAttribute('aria-controls', dialog.id);
            link.addEventListener('click', (event) => {
                if (!mobile.matches || dialog.open || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
                event.preventDefault();
                trigger = link;
                dialog.append(nav);
                dialog.showModal();
            });
        });

        dialog.addEventListener('close', () => {
            if (dialog.open) return;
            slot.after(nav);
            const fallback = nav.querySelector('[aria-current="page"]') || nav.querySelector('nav a');
            (mobile.matches ? trigger : fallback)?.focus();
            trigger = null;
        });
        mobile.addEventListener('change', () => {
            if (!mobile.matches && dialog.open) dialog.close();
        });
        document.querySelector('.ng-ac')?.classList.add('ng-ac-menu-ready');
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', setupProfile, { once: true });
        document.addEventListener('DOMContentLoaded', setupAccountMenu, { once: true });
    } else {
        setupProfile();
        setupAccountMenu();
    }
})();
