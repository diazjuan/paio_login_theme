/**
 * Tasks card of the Clinical Dashboard: marks a reminder or a message as done, after a confirmation in
 * its row.
 *
 * A row has one state in data-state, and the stylesheet shows the texts of that state:
 *   open      not done
 *   confirm   the user ticked it; nothing is sent yet
 *   saving    sent, no answer yet
 *   done      saved; stays struck through until the card loads again
 *   closed    it was already done, for example in another tab or by another receiver
 *   failed    the server did not save it
 *   unknown   no answer, so it may be saved or not
 *
 * The card can load again while a request is running, which replaces the rows. So the state belongs to
 * the task and not to the row.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */
(function () {
    'use strict';

    const CARD = 'tasks';
    /** Counters whose number changes with a task. A user without the permission has no such frame. */
    const COUNTERS = '.paio-counter[data-card="tasks-due"], .paio-counter[data-card="messages"]';
    const CLOSED_BEFORE = 409;

    const page = document.getElementById('paio-dashboard');
    /** Task => its state, while a request runs and until its result was shown in a row. */
    const results = new Map();

    function show(row, state) {
        const box = row.querySelector('.paio-task-box');
        row.dataset.state = state;
        box.checked = ['confirm', 'saving', 'done', 'closed'].includes(state);
        box.disabled = ['saving', 'done', 'closed'].includes(state);
    }

    const rowOf = (task) => page.querySelector(`.paio-task[data-task="${CSS.escape(task)}"]`);

    /** Shows a result now, or when the card that is loading has its rows. */
    function showResult(task, state) {
        const row = rowOf(task);
        if (row === null) {
            results.set(task, state);
            return;
        }
        results.delete(task);
        const hadFocus = row.contains(document.activeElement);
        show(row, state);
        if (hadFocus && row.querySelector('.paio-task-box').disabled === false) {
            row.querySelector('.paio-task-box').focus();
        }
    }

    async function save(row) {
        const { task, action, item } = row.dataset;
        results.set(task, 'saving');
        show(row, 'saving');
        row.focus(); // The button with the focus is hidden now.
        let state = 'unknown';
        try {
            const answer = await window.paioDashboard.request(CARD, { action, item });
            state = answer.done === true ? 'done' : 'unknown';
        } catch (error) {
            if (error.status !== undefined) {
                state = error.status === CLOSED_BEFORE ? 'closed' : 'failed';
            }
        }
        showResult(task, state);
        if (state !== 'failed') {
            page.querySelectorAll(COUNTERS).forEach(window.paioDashboard.load);
        }
    }

    page.addEventListener('change', (event) => {
        if (event.target.matches('.paio-task-box')) {
            show(event.target.closest('.paio-task'), event.target.checked ? 'confirm' : 'open');
        }
    });

    page.addEventListener('click', (event) => {
        const row = event.target.closest('.paio-task');
        if (row === null || row.dataset.state !== 'confirm') {
            return;
        }
        if (event.target.closest('.paio-task-confirm')) {
            save(row);
        } else if (event.target.closest('.paio-task-cancel')) {
            show(row, 'open');
            row.querySelector('.paio-task-box').focus();
        }
    });

    page.addEventListener('paio-card-loaded', (event) => {
        if (event.target.dataset.card !== CARD) {
            return;
        }
        for (const [task, state] of [...results]) {
            const row = rowOf(task);
            if (row !== null) {
                show(row, state);
            }
            if (state !== 'saving') {
                results.delete(task);
            }
        }
    });
}());
