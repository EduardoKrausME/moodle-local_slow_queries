// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * script.js
 *
 * @package   local_slow_queries
 * @copyright 2026 Eduardo Kraus {@link https://eduardokraus.com}
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

(() => {
    const body = document.body;
    const root = document.documentElement;
    const header = document.querySelector('.site-header');
    const menu = document.querySelector('.menu-button');
    const nav = document.querySelector('.site-header nav');
    const headerActions = document.querySelector('.header-actions');
    const themeKey = 'slow-queries-theme';
    const portuguese = root.lang.toLowerCase().startsWith('pt');
    const themeLabel = dark => portuguese ? (dark ? 'Ativar modo claro' : 'Ativar modo escuro') : (dark ? 'Switch to light mode' : 'Switch to dark mode');
    const menuLabel = open => portuguese ? (open ? 'Fechar menu' : 'Abrir menu') : (open ? 'Close menu' : 'Open menu');

    const preferredTheme = () => (
        window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'
    );

    const currentTheme = () => root.dataset.theme || preferredTheme();

    const syncThemeButton = button => {
        if (!button) return;
        const dark = currentTheme() === 'dark';
        button.innerHTML = '<span aria-hidden="true">' + (dark ? '☀' : '☾') + '</span>';
        button.setAttribute('aria-label', themeLabel(dark));
        button.setAttribute('title', themeLabel(dark));
        button.setAttribute('aria-pressed', dark ? 'true' : 'false');
    };

    let themeButton = null;
    if (headerActions) {
        themeButton = document.createElement('button');
        themeButton.type = 'button';
        themeButton.className = 'theme-toggle';
        headerActions.insertBefore(themeButton, menu || null);

        themeButton.addEventListener('click', () => {
            const next = currentTheme() === 'dark' ? 'light' : 'dark';
            root.dataset.theme = next;
            localStorage.setItem(themeKey, next);
            syncThemeButton(themeButton);
        });
        syncThemeButton(themeButton);
    }

    if (window.matchMedia) {
        const media = window.matchMedia('(prefers-color-scheme: dark)');
        const onSystemThemeChange = event => {
            if (localStorage.getItem(themeKey)) return;
            root.dataset.theme = event.matches ? 'dark' : 'light';
            syncThemeButton(themeButton);
        };
        if (media.addEventListener) media.addEventListener('change', onSystemThemeChange);
        else if (media.addListener) media.addListener(onSystemThemeChange);
    }

    const syncHeader = () => header?.classList.toggle('scrolled', window.scrollY > 10);
    syncHeader();
    window.addEventListener('scroll', syncHeader, {passive:true});

    menu?.addEventListener('click', () => {
        const open = !body.classList.contains('menu-open');
        body.classList.toggle('menu-open', open);
        menu.setAttribute('aria-expanded', open ? 'true' : 'false');
        menu.textContent = open ? '×' : '☰';
        menu.setAttribute('aria-label', menuLabel(open));
    });

    const mdlMenu = nav?.querySelector('.plugin-nav');
    document.addEventListener('click', event => {
        if (mdlMenu?.open && !mdlMenu.contains(event.target)) mdlMenu.open = false;
    });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && mdlMenu?.open) {
            mdlMenu.open = false;
            mdlMenu.querySelector('summary')?.focus();
        }
    });

    nav?.querySelectorAll('a').forEach(a => a.addEventListener('click', () => {
        if (mdlMenu) mdlMenu.open = false;
        body.classList.remove('menu-open');
        menu?.setAttribute('aria-expanded', 'false');
        if (menu) {
            menu.textContent = '☰';
            menu.setAttribute('aria-label', menuLabel(false));
        }
    }));

    document.querySelectorAll('a[href^="#"]').forEach(a => {
        a.addEventListener('click', e => {
            const id = a.getAttribute('href');
            if (!id || id === '#') return;
            const target = document.querySelector(id);
            if (!target) return;
            e.preventDefault();
            target.scrollIntoView({behavior:'smooth', block:'start'});
        });
    });
})();