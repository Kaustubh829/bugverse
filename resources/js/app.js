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

// Theme persistence (light | dark | system)
window.bugverseTheme = {
    get() {
        return localStorage.getItem('bugverse-theme') || 'light';
    },
    resolve(theme) {
        if (theme === 'system') {
            return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
        }
        return theme;
    },
    set(theme) {
        localStorage.setItem('bugverse-theme', theme);
        const effective = this.resolve(theme);
        document.documentElement.classList.toggle('dark', effective === 'dark');
        window.dispatchEvent(new CustomEvent('theme-changed', { detail: { theme, effective } }));
    },
    toggle() {
        const current = this.resolve(this.get());
        this.set(current === 'dark' ? 'light' : 'dark');
    }
};

window.addEventListener('apply-personalization', (e) => {
    if (e.detail?.theme) window.bugverseTheme.set(e.detail.theme);
    if (e.detail?.density) {
        document.body.classList.toggle('density-compact', e.detail.density === 'compact');
    }
});
