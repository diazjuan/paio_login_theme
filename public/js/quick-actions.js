/**
 * Quick actions below the menu: New Patient, New Appointment and New Note.
 *
 * The menu does not depend on this file. Without it the actions stay hidden.
 *
 * New Note opens through the patient check of js/patient-check.js. Without that file it stays hidden.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */
(function () {
    'use strict';

    const NEW_PATIENT = '/interface/new/new.php';
    const ADD_APPOINTMENT = '/interface/main/calendar/add_edit_event.php';
    const CALENDAR = '/interface/main/calendar/index.php';
    const APPOINTMENT_DIALOG = 'paioNewAppointment';
    /** Size of the dialog in pixels, as the calendar opens it. */
    const APPOINTMENT_WIDTH = 780;
    const APPOINTMENT_HEIGHT = 675;
    /** Deepest menu level read, as in src/Menu/MenuTree.php. */
    const MAX_MENU_DEPTH = 12;

    const appData = () => window.app_view_model.application_data;

    /** First menu entry that opens the new patient screen, or undefined. */
    function newPatientEntry() {
        let level = appData().menu();
        for (let depth = 0; depth < MAX_MENU_DEPTH && level.length > 0; depth += 1) {
            const found = level.find((entry) => !entry.header && entry.url() === NEW_PATIENT);
            if (found) {
                return found;
            }
            level = level.filter((entry) => entry.header).flatMap((entry) => entry.children());
        }
        return undefined;
    }

    /** Number of the patient in the patient bar, or null. */
    function barPatient() {
        const patient = appData().patient();
        return patient ? Number(patient.pid()) : null;
    }

    /** The calendar keeps its day and view. Without an open calendar there is nothing to refresh. */
    function refreshCalendar() {
        document.querySelectorAll('#framesDisplay iframe').forEach((frame) => {
            try {
                if (frame.contentWindow.location.pathname.endsWith(CALENDAR)) {
                    frame.contentWindow.refreshme();
                }
            } catch (error) {
                console.warn('Quick actions: a tab was not refreshed.', error);
            }
        });
    }

    function openNewPatient(event) {
        const entry = newPatientEntry();
        if (entry) {
            window.menuActionClick(entry, event);
        }
    }

    /**
     * Opens the appointment dialog, with the patient of the bar when there is one.
     *
     * The dialog calls its opener to refresh the calendar, and sets opener.document.location to
     * open the new patient screen. With the main screen as opener that would replace all of
     * OpenEMR, so the dialog gets this object, which opens the tab instead.
     */
    function openAppointment(event) {
        if (document.getElementById(APPOINTMENT_DIALOG)) {
            return;
        }
        const pid = barPatient();
        const query = pid === null ? '' : `?patientid=${encodeURIComponent(pid)}`;
        const opener = {
            closed: false,
            refreshme: refreshCalendar,
            document: { set location(_address) { openNewPatient(event); } },
        };
        window.dlgopen(window.webroot_url + ADD_APPOINTMENT + query, APPOINTMENT_DIALOG, APPOINTMENT_WIDTH, APPOINTMENT_HEIGHT);
        window.set_opener(APPOINTMENT_DIALOG, opener);
    }

    function start() {
        const section = document.getElementById('paio-quick');
        if (!section || !window.app_view_model) {
            return;
        }
        const button = (action) => section.querySelector(`[data-action="${action}"]`);
        const [patient, appointment] = ['patient', 'appointment'].map(button);
        const note = window.paioOpenVisit ? button('note') : null;
        const noteTitle = note?.title;
        const noteIcon = note?.querySelector('.paio-quick-icon');
        let isOpening = false;

        const update = () => {
            patient.hidden = newPatientEntry() === undefined;
            if (note) {
                const hasPatient = barPatient() !== null;
                note.hidden = false;
                note.disabled = !hasPatient || isOpening;
                note.title = hasPatient ? noteTitle : note.dataset.hint;
                note.classList.toggle('paio-quick-no-patient', !hasPatient);
                // Confirming the patient can take some seconds.
                note.setAttribute('aria-busy', String(isOpening));
                noteIcon.classList.toggle('fa-file-medical', !isOpening);
                noteIcon.classList.toggle('fa-spinner', isOpening);
                noteIcon.classList.toggle('fa-spin', isOpening);
            }
            section.hidden = patient.hidden && !appointment && !note;
        };

        patient.addEventListener('click', openNewPatient);
        appointment?.addEventListener('click', openAppointment);
        // Changes below run later: a button disabled in its own click would not close the sidebar on
        // small screens, see js/sidebar-small.js. The timer also keeps an error here out of the
        // OpenEMR code that changed the patient or the menu.
        const updateLater = () => window.setTimeout(update, 0);

        note?.addEventListener('click', () => window.paioOpenVisit());
        // Sent for New Note and for the two OpenEMR buttons with the same check.
        document.addEventListener('paio-visit-opening', (event) => {
            isOpening = event.detail;
            updateLater();
        });
        appData().patient.subscribe(updateLater);
        appData().menu.subscribe(updateLater);
        update();
    }

    // The page body does not exist yet when this file runs.
    document.addEventListener('DOMContentLoaded', start);
}());
