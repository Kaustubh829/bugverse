import './bootstrap';
import Chart from 'chart.js/auto';
import { createIcons, icons } from 'lucide';

window.Chart = Chart;
window.LucideIcons = icons;

window.renderLucideIcons = () => {
    try {
        createIcons({ icons });
    } catch (e) {
        // Ignore non-critical icon render errors
    }
};

document.addEventListener('DOMContentLoaded', () => {
    window.renderLucideIcons();
});

document.addEventListener('livewire:navigated', () => {
    window.renderLucideIcons();
});

document.addEventListener('livewire:initialized', () => {
    if (window.Livewire) {
        Livewire.hook('morph.updated', () => {
            requestAnimationFrame(() => window.renderLucideIcons());
        });
    }
});

// Theme persistence
window.bugverseTheme = {
    get() {
        return localStorage.getItem('bugverse-theme') || 'light';
    },
    set(theme) {
        localStorage.setItem('bugverse-theme', theme);
        document.documentElement.classList.toggle('dark', theme === 'dark');
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme } }));
    },
    toggle() {
        this.set(this.get() === 'dark' ? 'light' : 'dark');
    }
};
