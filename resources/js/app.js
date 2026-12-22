import './bootstrap';
import './vokalearn-media';
import './auth-login';
import './homeroom-leger';
import './grade-trend-chart';

// Accessible global Escape handler for vanilla dialog modals & double-submit protection for standard POST forms
document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape') return;
    const openDialogs = document.querySelectorAll(
        '[role="dialog"][aria-modal="true"]:not(.hidden):not([x-show]):not([data-alpine-dialog])'
    );
    if (openDialogs.length > 0) {
        const topDialog = openDialogs[openDialogs.length - 1];
        topDialog.classList.add('hidden');
    }
});

document.addEventListener('submit', (event) => {
    if (event.defaultPrevented) return;
    const form = event.target;
    if (!(form instanceof HTMLFormElement)) return;
    if (form.hasAttribute('data-no-submit-guard') || form.hasAttribute('wire:submit') || form.hasAttribute('wire:submit.prevent')) {
        return;
    }
    const method = (form.getAttribute('method') || 'GET').toUpperCase();
    if (method === 'GET') return;

    if (form.dataset.vokaSubmitting === 'true') {
        event.preventDefault();
        return;
    }
    form.dataset.vokaSubmitting = 'true';

    // Preserve clicked submit button name/value before disabling controls (e.g. bulk action buttons)
    const submitter = event.submitter;
    if ((submitter instanceof HTMLButtonElement || submitter instanceof HTMLInputElement) && submitter.name) {
        let mirror = form.querySelector('input[type="hidden"][data-voka-submitter-mirror="1"]');
        if (!mirror) {
            mirror = document.createElement('input');
            mirror.type = 'hidden';
            mirror.setAttribute('data-voka-submitter-mirror', '1');
            form.appendChild(mirror);
        }
        mirror.name = submitter.name;
        mirror.value = submitter.value;
    }

    form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
        btn.setAttribute('aria-busy', 'true');
        btn.disabled = true;
    });
});

window.addEventListener('pageshow', (event) => {
    if (!event.persisted) return;
    document.querySelectorAll('form[data-voka-submitting="true"]').forEach((form) => {
        delete form.dataset.vokaSubmitting;
        form.querySelectorAll('input[data-voka-submitter-mirror="1"]').forEach((el) => el.remove());
        form.querySelectorAll('button[type="submit"], input[type="submit"]').forEach((btn) => {
            btn.removeAttribute('aria-busy');
            btn.disabled = false;
        });
    });
});

if ('serviceWorker' in navigator && window.location.protocol !== 'file:') {
    window.addEventListener('load', () => {
        const swUrl = document.querySelector('meta[name="sw-url"]')?.getAttribute('content') || '/sw.js';
        navigator.serviceWorker.register(swUrl).catch(() => {});
    });
}
