/**
 * Shows the full text of a field as its tooltip, for fields that can be shorter than their value.
 *
 * Runs on the screens listed in ResultFields. It reads the field when the pointer or the keyboard
 * reaches it, so text typed since then is included. It changes no value and sends nothing.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */
(() => {
    'use strict';

    const FIELDS = 'form > .table-hover .form-control, #form_title';
    // Tooltip OpenEMR gave to a field, such as the help for a date. It stays after the value.
    const ownTitles = new WeakMap();

    const textOf = (field) => (field.tagName === 'SELECT' ? field.selectedOptions[0]?.text ?? '' : field.value).trim();

    function showFullText(event) {
        const field = event.target instanceof Element ? event.target.closest(FIELDS) : null;
        if (!field) {
            return;
        }
        if (!ownTitles.has(field)) {
            ownTitles.set(field, field.title);
        }
        field.title = [textOf(field), ownTitles.get(field)].filter(Boolean).join('\n');
    }

    document.addEventListener('mouseover', showFullText);
    document.addEventListener('focusin', showFullText);
})();
