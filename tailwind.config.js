import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Livewire/**/*.php',
    ],
    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', 'ui-sans-serif', 'system-ui', '-apple-system', 'sans-serif'],
                mono: ['JetBrains Mono', 'ui-monospace', 'SFMono-Regular', 'monospace'],
            },
            colors: {
                bv: {
                    bg: 'var(--bv-bg)',
                    surface: 'var(--bv-surface)',
                    elevated: 'var(--bv-elevated)',
                    border: 'var(--bv-border)',
                    'border-strong': 'var(--bv-border-strong)',
                    text: 'var(--bv-text)',
                    muted: 'var(--bv-muted)',
                    subtle: 'var(--bv-subtle)',
                    accent: 'var(--bv-accent)',
                    'accent-hover': 'var(--bv-accent-hover)',
                    'accent-soft': 'var(--bv-accent-soft)',
                },
            },
            boxShadow: {
                'bv-sm': '0 1px 2px 0 rgba(16, 16, 20, 0.04)',
                'bv-md': '0 4px 16px -2px rgba(16, 16, 20, 0.08), 0 2px 4px -2px rgba(16, 16, 20, 0.04)',
            },
        },
    },
    plugins: [forms, typography],
};
