import './bootstrap';

import Alpine from 'alpinejs';

// Livewire 3 (loaded on admin & app layouts) already bundles and starts its
// own Alpine instance. Only boot our own on pages without Livewire so we
// never run two Alpine instances or overwrite Livewire's window.Alpine.
if (!window.Livewire && !window.Alpine) {
    window.Alpine = Alpine;
    Alpine.start();
}

// Loading state untuk form AI Newsroom (mencegah klik ganda saat request berjalan).
document.addEventListener('submit', (event) => {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-loading')) {
        return;
    }
    if (event.defaultPrevented) {
        return;
    }

    const button = event.submitter || form.querySelector('button[type="submit"]');
    if (!button || button.disabled) {
        return;
    }

    button.disabled = true;
    button.dataset.originalHtml = button.innerHTML;
    const label = button.dataset.loadingText || form.dataset.loadingText || 'Memproses...';
    button.innerHTML = '<span class="ai-spinner" aria-hidden="true"></span><span>' + label + '</span>';
});
