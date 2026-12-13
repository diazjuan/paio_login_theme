/**
 * Opens a new visit only for the patient shown in the patient bar.
 *
 * The OpenEMR visit screen works on the patient of the server session, not on the one in the patient
 * bar. They differ while a patient is loading, and after screens that change only the session, such
 * as the review of results. So the form opens only when both are the same patient, and this is
 * checked again after the form has loaded.
 *
 * Used by New Note, by the menu entry that opens the visit screen, and by the plus button of the
 * patient bar. For the last two this file catches the click before OpenEMR gets it. No OpenEMR
 * function is replaced, because other screens call them. Without this file both buttons work as in
 * standard OpenEMR.
 *
 * window.paioOpenVisit() opens a visit with the check. The event "paio-visit-opening" on the document
 * tells with its detail, true or false, if a visit is being opened.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */
(function () {
    'use strict';

    const VISIT = '/interface/forms/newpatient/new.php';
    const CHART = '/interface/patient_file/summary/demographics.php';
    /** Tab of the visit in OpenEMR. */
    const VISIT_TAB = 'enc';
    /** Menu target of entries that open in a dialog instead of a tab. */
    const DIALOG_TARGET = 'pop';
    /** Times in milliseconds. */
    const ANSWER_LIMIT = 20000;
    const TAB_LIMIT = 60000;
    const PATIENT_LOADING_LIMIT = 6000;
    const POLL_INTERVAL = 50;
    const MAX_ATTEMPTS = 2;

    /** True from the click until the form is confirmed, so a double click opens one form. */
    let isOpening = false;

    /** Number of the patient in the patient bar, or null. */
    function barPatient() {
        const patient = window.app_view_model.application_data.patient();
        return patient ? Number(patient.pid()) : null;
    }

    const pause = (time) => new Promise((resolve) => { window.setTimeout(resolve, time); });

    /** Result of `promise`; fails when it takes longer than ANSWER_LIMIT. */
    function inTime(promise, what) {
        const limit = pause(ANSWER_LIMIT).then(() => { throw new Error(`no answer: ${what}`); });
        return Promise.race([promise, limit]);
    }

    /** Number of the patient in the server session, 0 for none. Fails when the answer is no number. */
    async function sessionPatient() {
        const pid = Number(JSON.parse(await inTime(window.getSessionValue('pid'), 'patient of the session')));
        if (!Number.isInteger(pid)) {
            throw new Error('the patient of the session is not a number');
        }
        return pid;
    }

    /**
     * Waits until the tab `name` has loaded the address it was given in this same step, or until the
     * tab is closed. Fails when there is no such tab or it takes longer than TAB_LIMIT.
     */
    async function tabLoaded(name) {
        const frame = document.querySelector(`iframe[name="${name}"]`);
        if (!frame) {
            throw new Error(`tab not open: ${name}`);
        }
        let isLoaded = false;
        frame.addEventListener('load', () => { isLoaded = true; }, { once: true });
        for (let time = 0; time < TAB_LIMIT && frame.isConnected && !isLoaded; time += POLL_INTERVAL) {
            await pause(POLL_INTERVAL);
        }
        if (frame.isConnected && !isLoaded) {
            throw new Error(`tab not loaded: ${name}`);
        }
    }

    /** Waits for a patient that is being opened to reach the patient bar. */
    async function waitForBar(pid) {
        for (let time = 0; time < PATIENT_LOADING_LIMIT && barPatient() !== pid; time += POLL_INTERVAL) {
            await pause(POLL_INTERVAL);
        }
    }

    /** Opens the chart of the patient in the bar again, which sets the patient of the session. */
    async function reopenChart(pid) {
        window.navigateTab(`${window.webroot_url}${CHART}?set_pid=${encodeURIComponent(pid)}`, 'pat');
        await tabLoaded('pat');
        // The session lost its encounter with the change of patient, so the bar must not show one.
        if (barPatient() === pid) {
            window.left_nav.clearEncounter();
        }
    }

    /**
     * Patient that the bar and the session agree on, or null when none is selected. Fails when they
     * still differ after the chart was opened again.
     */
    async function confirmedPatient() {
        for (let attempt = 0; attempt < MAX_ATTEMPTS; attempt += 1) {
            const session = await sessionPatient();
            const shown = barPatient();
            if (shown === null || shown === session) {
                return shown;
            }
            await waitForBar(session);
            const now = barPatient();
            if (now !== null && now !== session) {
                await reopenChart(now);
            }
        }
        const session = await sessionPatient();
        if (barPatient() !== null && barPatient() !== session) {
            throw new Error('the patient bar and the session have different patients');
        }
        return barPatient();
    }

    /** True when the form in the tab is for patient `pid`. Closes the tab otherwise, or on an error. */
    async function isFormConfirmed(pid, tab) {
        try {
            await tabLoaded(tab);
            // With another patient in the bar, OpenEMR has put the visits of that patient in the tab.
            if (await sessionPatient() === pid || barPatient() !== pid) {
                return true;
            }
        } catch (error) {
            window.tabCloseByName(tab);
            throw error;
        }
        window.tabCloseByName(tab);
        return false;
    }

    /** Runs `open`, which puts the form in `tab`, once the patient is confirmed. */
    async function openConfirmed(open, tab) {
        for (let attempt = 0; attempt < MAX_ATTEMPTS; attempt += 1) {
            const pid = await confirmedPatient();
            if (pid === null) {
                return;
            }
            open();
            if (tab === DIALOG_TARGET || await isFormConfirmed(pid, tab)) {
                return;
            }
        }
        throw new Error('the patient changed while the visit was opening');
    }

    function setOpening(value) {
        isOpening = value;
        document.documentElement.classList.toggle('paio-visit-opening', value);
        document.dispatchEvent(new CustomEvent('paio-visit-opening', { detail: value }));
    }

    /**
     * Opens a new visit for the patient in the bar, or shows a message when that patient cannot be
     * confirmed. Does nothing while another visit is being opened. Never fails.
     *
     * @param {Function} open OpenEMR function that opens the form.
     * @param {string} tab    Name of the tab it uses.
     */
    async function openVisit(open = () => window.newEncounter(), tab = VISIT_TAB) {
        if (isOpening) {
            return;
        }
        setOpening(true);
        try {
            await openConfirmed(open, tab);
        } catch (error) {
            console.warn('Patient check: the visit was not opened.', error);
            window.alert(document.getElementById('paio-quick').dataset.patientError);
        } finally {
            setOpening(false);
        }
    }

    /** What a click on `target` opens, as arguments of openVisit(), or null for anything else. */
    function visitOfClick(target) {
        if (!(target instanceof Element)) {
            return null;
        }
        // Not the button of a therapy group, which calls clickNewGroupEncounter.
        if (target.closest('#attendantData [data-bind*="clickNewEncounter"]')) {
            return [() => window.clickNewEncounter(), VISIT_TAB];
        }
        const button = target.closest('#mainMenu button.menuLabel');
        const entry = button ? window.ko.dataFor(button) : null;
        if (entry?.url?.().split('?')[0] !== VISIT) {
            return null;
        }
        return [() => window.menuActionClick(entry, { currentTarget: button }), entry.target];
    }

    function catchClick(event) {
        const visit = visitOfClick(event.target);
        if (visit === null) {
            return;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        // Open lists and a sidebar over the page close on a click that reaches the document.
        document.dispatchEvent(new MouseEvent('click'));
        openVisit(...visit);
    }

    window.paioOpenVisit = () => openVisit();
    // In the capture phase, so it runs before the click functions of OpenEMR on the button.
    document.addEventListener('click', catchClick, true);
}());
