/**
 * Marks the menu entry of each visible tab. The menu itself works without this file.
 *
 * The button of the entry gets aria-current="page"; the headings above it get the class
 * paio-nav-current, so the place is visible when a heading is closed.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */
(function () {
    'use strict';

    const ENCOUNTER_SCREEN = '/interface/patient_file/encounter/encounter_top.php';

    /** Form name when the address opens an encounter form, else an empty string. */
    function encounterForm(address) {
        const isForm = address.pathname.endsWith(ENCOUNTER_SCREEN) || address.pathname.endsWith('/load_form.php');
        return isForm ? address.searchParams.get('formname') ?? '' : '';
    }

    /**
     * How well a menu entry matches a tab: 3 same address, 2 same encounter form (OpenEMR opens it
     * under another address), 1 same screen with other parameters, 0 no match.
     */
    function matchLevel(entry, tab) {
        if (entry.target !== tab.name) {
            return 0;
        }
        const wanted = new URL(window.webroot_url + entry.url(), window.location.href);
        const shown = new URL(tab.url, window.location.href);
        if (wanted.href === shown.href) {
            return 3;
        }
        if (encounterForm(shown) !== '' && encounterForm(shown) === encounterForm(wanted)) {
            return 2;
        }
        return wanted.search === '' && wanted.pathname === shown.pathname ? 1 : 0;
    }

    /** Buttons with the best match for a tab; empty when no entry opens that screen. */
    function buttonsFor(buttons, tab) {
        const levels = buttons.map((button) => matchLevel(window.ko.dataFor(button), tab));
        const best = Math.max(0, ...levels);
        return best === 0 ? [] : buttons.filter((button, i) => levels[i] === best);
    }

    function markCurrent(menu, tabs) {
        const buttons = [...menu.querySelectorAll('button.menuLabel')];
        const current = new Set(tabs.flatMap((tab) => buttonsFor(buttons, tab)));
        buttons.forEach((button) => {
            if (current.has(button)) {
                button.setAttribute('aria-current', 'page');
            } else {
                button.removeAttribute('aria-current');
            }
        });
        menu.querySelectorAll('.menuSection').forEach((section) => {
            section.classList.toggle('paio-nav-current', section.querySelector('[aria-current]') !== null);
        });
    }

    function start() {
        const menu = document.getElementById('mainMenu');
        const data = window.app_view_model?.application_data;
        if (!menu || !data) {
            return;
        }
        const visibleTabs = window.ko.computed(() => {
            data.menu(); // A changed menu has new buttons to mark.
            return data.tabs.tabsList().filter((tab) => tab.visible()).map((tab) => ({ name: tab.name(), url: tab.url() }));
        });
        // A timer keeps an error here out of the OpenEMR code that changed the tab, and joins the
        // several changes of one click.
        let timer = 0;
        const update = () => {
            window.clearTimeout(timer);
            timer = window.setTimeout(() => markCurrent(menu, visibleTabs()), 0);
        };
        visibleTabs.subscribe(update);
        update();
    }

    // The page body does not exist yet when this file runs.
    document.addEventListener('DOMContentLoaded', start);
}());
