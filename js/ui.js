/*
 * Shared behaviour of the design system (identical in both projects):
 * light/dark switch and the "Mehr" menu on phones.
 */
(function () {
    'use strict';

    function currentTheme() {
        return document.documentElement.dataset.theme ||
            (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    }

    function updateThemeButtons() {
        const dark = currentTheme() === 'dark';
        document.querySelectorAll('[data-theme-toggle] span').forEach(label => {
            label.textContent = dark ? 'Helle Ansicht' : 'Dunkle Ansicht';
        });
    }

    function setMore(open) {
        const more = document.getElementById('more-menu');
        if (!more) return;
        more.classList.toggle('open', open);
        document.querySelectorAll('[data-more-toggle]').forEach(b => b.setAttribute('aria-expanded', String(open)));
    }

    document.addEventListener('click', event => {
        if (event.target.closest('[data-theme-toggle]')) {
            const next = currentTheme() === 'dark' ? 'light' : 'dark';
            document.documentElement.dataset.theme = next;
            try { localStorage.setItem('theme', next); } catch (e) { /* only not remembered */ }
            updateThemeButtons();
            return;
        }
        const more = document.getElementById('more-menu');
        if (event.target.closest('[data-more-toggle]')) {
            setMore(!more.classList.contains('open'));
        } else if (more && (event.target === more || event.target.closest('#more-menu .nav-item'))) {
            setMore(false);
        }
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') setMore(false);
    });
    document.addEventListener('DOMContentLoaded', updateThemeButtons);
})();
