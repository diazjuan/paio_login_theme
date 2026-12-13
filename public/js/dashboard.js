/**
 * Clinical Dashboard: loads each card on its own and opens screens and patients in the tabs.
 *
 * The page gives one element with data-card per card. Inside it, data-part="content" gets the
 * content, and the two template elements "loading" and "error" hold the other states. Attributes of
 * buttons, also inside the content of a card:
 *   data-path, data-tab   open an OpenEMR screen in a tab
 *   data-patient          open the chart of a patient
 *   data-retry            load the card again
 *
 * Scripts of single cards use window.paioDashboard:
 *   request(card, fields)  sends a request for a card; gives the answer, or fails
 *   load(frame)            loads the card of a frame again
 * The event "paio-card-loaded" reaches the document from a frame that has new content.
 *
 * No patient data is written to the console or to the storage of the browser. There is no automatic
 * refresh.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */
(function () {
    'use strict';

    const CHART = '/interface/patient_file/summary/demographics.php';
    const PATIENT_TAB = 'pat';
    /** Times in milliseconds. */
    const ANSWER_LIMIT = 30000;
    const OPENING_LIMIT = 20000;
    /** Card that every user may see, to ask if the session has ended. */
    const CARD_OF_ALL = 'tasks-due';

    const page = document.getElementById('paio-dashboard');
    /** The main screen, which has the tabs. */
    const main = window.top;
    /** Last request of each frame, so that an older answer is not shown over a newer one. */
    const lastRequest = new WeakMap();
    let isLeaving = false;

    /**
     * True when OpenEMR answered in place of dashboard_card.php because the session has ended. The request
     * that meets the time limit gets a script that opens the login screen, which does not run here. Every
     * later one gets 400 without JSON. An error page of the database also has no JSON, but status 200 and
     * not that script, so it does not count.
     */
    function isSessionEnd(response, body) {
        const isJson = (response.headers.get('Content-Type') ?? '').includes('json');
        return !isJson && (response.status === 400 || body.includes('top.timed_out = true'));
    }

    /** Opens the login screen in place of the main screen, as OpenEMR does after its time limit. */
    function openLogin() {
        if (isLeaving) {
            return;
        }
        isLeaving = true; // Several cards find out at the same time.
        main.timed_out = true; // The main screen then does not ask before it closes.
        main.location.href = `${main.webroot_url}/interface/login_screen.php?error=1&site=${encodeURIComponent(main.site_id_js)}`;
    }

    /**
     * Sends a request for a card. Fails on a status other than 200, after ANSWER_LIMIT, and when the
     * answer is not JSON. The error has the field "status" when the server answered with another status;
     * without it a change may have been saved. After the end of the session it opens the login screen.
     *
     * @param {string} card   Name of the card.
     * @param {Object} fields More fields, for example action and item.
     */
    async function request(card, fields = {}) {
        main.restoreSession?.();
        const response = await fetch(page.dataset.endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            cache: 'no-store',
            body: new URLSearchParams({ ...fields, card, csrf_token_form: page.dataset.token }),
            signal: AbortSignal.timeout(ANSWER_LIMIT),
        });
        const body = await response.text(); // Also after an error: an answer that is not read keeps the request open.
        if (isSessionEnd(response, body)) {
            openLogin();
        }
        if (!response.ok) {
            throw Object.assign(new Error(`dashboard answer ${response.status}`), { status: response.status });
        }
        return JSON.parse(body);
    }

    const part = (frame, name) => frame.querySelector(`[data-part="${name}"]`);

    function showState(frame, name) {
        part(frame, 'content').replaceChildren(part(frame, name).content.cloneNode(true));
    }

    /** Loads one card. Never fails: an error shows in the card. */
    async function load(frame) {
        const id = Symbol('request');
        lastRequest.set(frame, id);
        const isCurrent = () => lastRequest.get(frame) === id;
        frame.setAttribute('aria-busy', 'true');
        showState(frame, 'loading');
        try {
            const answer = await request(frame.dataset.card);
            if (typeof answer.html !== 'string') {
                throw new Error('dashboard answer without content');
            }
            if (isCurrent()) {
                part(frame, 'content').innerHTML = answer.html; // Escaped by the server.
                frame.dispatchEvent(new CustomEvent('paio-card-loaded', { bubbles: true }));
            }
        } catch (error) {
            if (isCurrent()) {
                showState(frame, 'error');
            }
        } finally {
            if (isCurrent()) {
                frame.setAttribute('aria-busy', 'false');
            }
        }
    }

    const loadAll = () => Promise.all([...page.querySelectorAll('[data-card]')].map(load));

    async function refresh(button) {
        button.disabled = true;
        await loadAll();
        button.disabled = false;
    }

    /**
     * Opens an address in a tab and shows the tab, as the OpenEMR menu does. Until the tab has loaded
     * other clicks do nothing, so two patients are never opened at the same time. The time limit is kept
     * in the main screen, because the dashboard and the list of results are two pages. It is a time and
     * not a flag, so it also ends when the page that set it is closed.
     */
    function open(address, tab, button) {
        if (Date.now() < (main.paioOpeningUntil ?? 0) || typeof main.navigateTab !== 'function') {
            return;
        }
        main.paioOpeningUntil = Date.now() + OPENING_LIMIT;
        button.classList.add('paio-opening');
        const finish = () => {
            window.clearTimeout(timer);
            main.paioOpeningUntil = 0;
            button.classList.remove('paio-opening');
        };
        const timer = window.setTimeout(finish, OPENING_LIMIT);
        main.navigateTab(main.webroot_url + address, tab, () => main.activateTabByName(tab, true));
        // OpenEMR calls the function above at once for a new tab, so the end of loading is read here.
        const target = main.document.querySelector(`iframe[name="${CSS.escape(tab)}"]`);
        target?.addEventListener('load', () => {
            finish();
            // After the end of the session OpenEMR can answer with nothing: the tab is empty, or has an error
            // page of the browser, which has no document here. A request then finds out and opens the login screen.
            if (!target.contentDocument?.body?.hasChildNodes()) {
                request(CARD_OF_ALL).catch(() => {}); // The tab already shows any other error.
            }
        }, { once: true });
    }

    page.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (button === null) {
            return;
        }
        const { patient, path, tab } = button.dataset;
        if (button.matches('.paio-dashboard-refresh')) {
            refresh(button);
        } else if (button.matches('[data-retry]')) {
            load(button.closest('[data-card]'));
        } else if (patient) {
            open(`${CHART}?set_pid=${encodeURIComponent(patient)}`, PATIENT_TAB, button);
        } else if (path && tab) {
            open(path, tab, button);
        }
    });

    window.paioDashboard = { request, load };
    // Scripts of single cards run after this file and before this event.
    document.addEventListener('DOMContentLoaded', loadAll);
}());
