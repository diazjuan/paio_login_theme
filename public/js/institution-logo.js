/*
 * Logo of the institution in Administration > Config: saves the chosen file or removes the logo.
 * The markup comes from src/Settings/LogoRow.php, which loads this script right after it.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */
(() => {
    'use strict';

    const row = document.getElementById('paio-logo');
    const image = document.getElementById('paio-logo-image');
    const file = document.getElementById('paio-logo-file');
    const save = document.getElementById('paio-logo-save');
    const remove = document.getElementById('paio-logo-remove');
    const message = document.getElementById('paio-logo-message');
    if (!row || !image || !file || !save || !remove || !message) {
        return;
    }

    const show = (text, failed) => {
        message.textContent = text;
        message.classList.toggle('text-danger', failed);
    };

    const isTooLarge = () => file.files.length > 0 && file.files[0].size > Number(row.dataset.max);

    const refresh = () => {
        save.disabled = file.files.length === 0 || isTooLarge();
        remove.disabled = false;
        remove.hidden = image.hidden;
    };

    const send = async (action) => {
        const body = new FormData();
        body.append('csrf_token_form', row.dataset.token);
        body.append('action', action);
        if (action === 'save') {
            body.append('logo', file.files[0]);
        }
        save.disabled = true;
        remove.disabled = true;
        try {
            const response = await fetch(row.dataset.url, { method: 'POST', body, credentials: 'same-origin' });
            const answer = await response.json();
            show(answer.message, !response.ok);
            if (response.ok) {
                image.hidden = !answer.logo;
                if (answer.logo) {
                    image.src = answer.logo;
                } else {
                    image.removeAttribute('src');
                }
                file.value = '';
            }
        } catch (error) {
            // Also when the session ended: the answer is then the login page and not JSON.
            console.error('PAIO Theme, logo:', error);
            show(row.dataset.failed, true);
        }
        refresh();
    };

    file.addEventListener('change', () => {
        show(isTooLarge() ? row.dataset.tooLarge : '', true);
        refresh();
    });
    save.addEventListener('click', () => send('save'));
    remove.addEventListener('click', () => send('remove'));
    save.hidden = false;
    refresh();
})();
