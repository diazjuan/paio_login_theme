/**
 * Collapses the sidebar to icons, closes it after a selection when it covers the page, and adds the
 * arrow and Escape keys.
 *
 * Works on top of two parts that need no script of the module: the headings are details elements,
 * and Bootstrap opens the sidebar with the menu button below 1200 pixels. When this file fails, the
 * sidebar keeps its full width and both still work.
 *
 * The sidebar covers the page in two cases: opened with the menu button on a small screen, or
 * collapsed to icons with a group open.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */
(function () {
    'use strict';

    const STORAGE_KEY = 'paio_sidebar_collapsed';
    const COLLAPSED = 'paio-sidebar-collapsed';
    const ICONS = 'paio-sidebar-icons';
    const OVER = 'paio-sidebar-over';
    const FIRST_LEVEL = '.paio-nav-list > li';

    const root = document.documentElement;
    const small = window.matchMedia('(max-width: 1199.98px)'); // Same width as in sidebar.css.

    /** The choice saved in this browser; false when there is none or storage is blocked. */
    function readChoice() {
        try {
            return window.localStorage.getItem(STORAGE_KEY) === '1';
        } catch (error) {
            console.info('Sidebar: browser storage is blocked, starting open.', error.name);
            return false;
        }
    }

    function saveChoice(collapsed) {
        try {
            window.localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
        } catch (error) {
            console.info('Sidebar: browser storage is blocked, the choice lasts until the page closes.', error.name);
        }
    }

    function clearState() {
        root.classList.remove(COLLAPSED, ICONS, OVER);
    }

    /** Name as tooltip while only icons show; first letters for an entry without an icon. */
    function labelIcons(menu, iconsOnly) {
        menu.querySelectorAll(`${FIRST_LEVEL} > .menuLabel, ${FIRST_LEVEL} > .menuSection > .menuLabel`).forEach((label) => {
            const name = label.querySelector('.paio-nav-text').textContent.trim();
            if (iconsOnly) {
                label.title = name;
            } else {
                label.removeAttribute('title');
            }
            if (label.querySelector('.paio-nav-icon:not(.fa-caret-right)') === null) {
                label.dataset.paioInitials = [...name].slice(0, 2).join('');
            }
        });
    }

    /** The sidebar of one page. Throws when the main screen lacks an expected element. */
    class Sidebar {
        constructor(collapsed) {
            this.collapsed = collapsed;
            this.menu = document.getElementById('mainMenu');
            this.nav = this.menu.querySelector('.paio-nav');
            this.toggle = this.menu.querySelector('.paio-sidebar-toggle');
            this.menuButton = document.querySelector('#mainBox > nav > .navbar-toggler');
            this.menuButton.setAttribute('aria-label', this.nav.querySelector('.paio-nav-list').getAttribute('aria-label'));
        }

        openGroups() {
            return [...this.menu.querySelectorAll(`${FIRST_LEVEL} > .menuSection[open]`)];
        }

        coversPage() {
            return small.matches ? this.menu.classList.contains('show') : this.collapsed && this.openGroups().length > 0;
        }

        /** Shows the state. After an error the sidebar has its full width, so no entry stays hidden. */
        refresh() {
            try {
                this.showState();
            } catch (error) {
                clearState();
                throw error;
            }
        }

        /** Brings classes and attributes in line with the state. */
        showState() {
            const over = this.coversPage();
            const narrow = this.collapsed && !small.matches;
            root.classList.toggle(COLLAPSED, narrow);
            root.classList.toggle(ICONS, narrow && !over);
            root.classList.toggle(OVER, over);
            this.nav.querySelectorAll('.menuSection').forEach((group) => {
                group.querySelector('summary').setAttribute('aria-expanded', String(group.open));
            });
            labelIcons(this.menu, narrow && !over);
            const text = this.collapsed ? this.toggle.dataset.expand : this.toggle.dataset.collapse;
            this.toggle.title = text;
            this.toggle.setAttribute('aria-label', text);
        }

        closeGroups() {
            this.openGroups().forEach((group) => { group.open = false; });
        }

        switchCollapsed() {
            this.collapsed = !this.collapsed;
            saveChoice(this.collapsed);
            if (this.collapsed) {
                this.closeGroups();
            }
            this.refresh();
        }

        /** A group left open on the small screen would open the icons over the page. */
        changeWidth() {
            if (this.collapsed && !small.matches) {
                this.closeGroups();
            }
            this.refresh();
        }

        /** Closes the sidebar over the page. Focus inside it moves to the control that opened it. */
        close() {
            const focused = this.menu.contains(document.activeElement) ? document.activeElement : null;
            if (small.matches) {
                window.jQuery(this.menu).collapse('hide');
                if (focused) {
                    this.menuButton.focus();
                }
                return;
            }
            this.closeGroups();
            this.refresh();
            focused?.closest(FIRST_LEVEL)?.querySelector('.menuLabel').focus();
        }

        /** Closes the sidebar over the page when the user clicks or moves the focus outside it. */
        leave(target) {
            if (this.coversPage() && !this.menu.contains(target) && !this.menuButton.contains(target)) {
                this.close();
            }
        }

        select(target) {
            const button = target.closest('button:enabled');
            if (button && button !== this.toggle && this.coversPage()) {
                this.close();
            }
        }

        escape() {
            if (this.coversPage()) {
                this.close();
                return;
            }
            const group = this.nav.contains(document.activeElement) ? document.activeElement.closest('.menuSection[open]') : null;
            if (group) {
                group.open = false;
                group.querySelector('summary').focus();
            }
        }

        /** Arrow towards the entries: opens a heading, or goes to its first entry. */
        enter(label, next) {
            if (!label.matches('summary')) {
                return;
            }
            if (label.parentElement.open) {
                next?.focus();
            } else {
                label.parentElement.open = true;
            }
        }

        /** Arrow away from the entries: closes a heading, or goes to the heading above. */
        back(label) {
            if (label.matches('[open] > summary')) {
                label.parentElement.open = false;
            } else {
                label.closest('.menuEntries')?.parentElement.querySelector('summary').focus();
            }
        }

        /** Returns true when the key was used. */
        moveFocus(key) {
            const label = document.activeElement;
            const labels = [...this.nav.querySelectorAll('summary, button.menuLabel:enabled')]
                .filter((e) => !e.matches('.menuSection:not([open]) > .menuEntries *'));
            const position = labels.indexOf(label);
            if (position === -1) {
                return false;
            }
            const rightToLeft = getComputedStyle(this.menu).direction === 'rtl';
            const actions = {
                ArrowDown: () => labels[position + 1]?.focus(),
                ArrowUp: () => labels[position - 1]?.focus(),
                Home: () => labels[0].focus(),
                End: () => labels[labels.length - 1].focus(),
                [rightToLeft ? 'ArrowLeft' : 'ArrowRight']: () => this.enter(label, labels[position + 1]),
                [rightToLeft ? 'ArrowRight' : 'ArrowLeft']: () => this.back(label),
            };
            if (!Object.hasOwn(actions, key)) {
                return false;
            }
            actions[key]();
            return true;
        }

        onKey(event) {
            if (event.defaultPrevented || event.ctrlKey || event.altKey || event.metaKey || event.shiftKey) {
                return;
            }
            if (event.key === 'Escape') {
                this.escape();
            } else if (this.moveFocus(event.key)) {
                event.preventDefault(); // The arrows would also scroll the list.
            }
        }

        connect() {
            const refresh = () => this.refresh();
            this.toggle.addEventListener('click', () => this.switchCollapsed());
            this.menu.addEventListener('click', (event) => this.select(event.target));
            this.menu.addEventListener('toggle', refresh, true); // This event does not bubble.
            window.jQuery(this.menu).on('shown.bs.collapse hidden.bs.collapse', refresh);
            small.addEventListener('change', () => this.changeWidth());
            document.addEventListener('click', (event) => this.leave(event.target));
            document.addEventListener('focusin', (event) => this.leave(event.target));
            document.addEventListener('keydown', (event) => this.onKey(event));
            // A changed menu has new headings without attributes.
            new MutationObserver(refresh).observe(this.nav, { childList: true, subtree: true });
        }
    }

    function start() {
        try {
            const sidebar = new Sidebar(collapsedAtStart);
            sidebar.refresh();
            sidebar.connect();
            const backdrop = document.createElement('div');
            backdrop.className = 'paio-sidebar-backdrop';
            document.getElementById('mainBox').append(backdrop);
            sidebar.toggle.hidden = false;
        } catch (error) {
            clearState(); // Icons without a working button would lock the menu.
            console.error('Sidebar: collapse and keyboard functions are off.', error);
        }
    }

    // Set before the first paint, so a collapsed sidebar does not open for a moment.
    const collapsedAtStart = readChoice();
    if (collapsedAtStart && !small.matches) {
        root.classList.add(COLLAPSED, ICONS);
    }
    document.addEventListener('DOMContentLoaded', start);
}());
