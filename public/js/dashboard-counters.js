/**
 * Tasks Due of the Clinical Dashboard: shows the part for reminders when the message center has loaded.
 * OpenEMR opens it on the part for messages, and no address selects the other one. dashboard.js has
 * started to open the screen before this listener runs.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */
(function () {
    'use strict';

    /** Milliseconds. After that a load of the tab is not the one of this click. */
    const LOADING_LIMIT = 20000;

    document.getElementById('paio-dashboard').addEventListener('click', (event) => {
        const counter = event.target.closest('button[data-card="tasks-due"]');
        const tab = counter && window.top.document.querySelector(`iframe[name="${CSS.escape(counter.dataset.tab)}"]`);
        tab?.addEventListener('load', () => {
            tab.contentDocument?.getElementById('reminders-li')?.click();
        }, { once: true, signal: AbortSignal.timeout(LOADING_LIMIT) });
    });
}());
