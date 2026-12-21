import './bootstrap';

import Alpine from 'alpinejs';

// Livewire 3 (loaded on admin & app layouts) already bundles and starts its
// own Alpine instance. Only boot our own on pages without Livewire so we
// never run two Alpine instances or overwrite Livewire's window.Alpine.
if (!window.Livewire && !window.Alpine) {
    window.Alpine = Alpine;
    Alpine.start();
}
