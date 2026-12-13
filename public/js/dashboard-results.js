/**
 * List of results to review: Show more adds the next rows below the last one.
 *
 * The button holds the position of that row, made by the server, and this script sends it back. After an
 * error the rows stay and the button works again. Refresh starts the list from the top.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */
(function () {
    'use strict';

    const CARD = 'results';

    async function showMore(button) {
        const list = button.closest('[data-card]').querySelector('.paio-rows');
        const end = button.closest('.paio-results-end');
        const problem = end.querySelector('.paio-results-error');
        button.disabled = true;
        problem.hidden = true;
        try {
            const answer = await window.paioDashboard.request(CARD, { ...button.dataset });
            const part = document.createElement('template');
            part.innerHTML = answer.html; // Escaped by the server.
            const rows = [...part.content.querySelectorAll('.paio-rows > li')];
            const newEnd = part.content.querySelector('.paio-results-end');
            if (newEnd === null) {
                throw new Error('answer without the end of the list');
            }
            if (!end.isConnected) {
                return; // Refresh has replaced the list while this request was running.
            }
            list.append(...rows);
            end.replaceWith(newEnd);
            // The button with the focus is gone. Continue with the first new row.
            rows[0]?.querySelector('button')?.focus();
        } catch (error) {
            problem.hidden = false;
            button.disabled = false;
        }
    }

    document.getElementById('paio-dashboard').addEventListener('click', (event) => {
        const button = event.target.closest('.paio-results-more');
        if (button !== null) {
            showMore(button);
        }
    });
}());
