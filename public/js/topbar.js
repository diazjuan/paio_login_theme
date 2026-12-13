/**
 * Patient search of the top bar: texts, shortcut hint, and focus on request.
 *
 * The form belongs to main.php and is absent when the setting search_any_patient is "none". Then
 * this file does nothing. The translated texts come from #paio-topbar-texts in the template.
 *
 * Answers the event "paio-search", sent by topbar-inner.js. preventDefault() on it means that the
 * search took the focus.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */
(function () {
    'use strict';

    const IS_MAC = /Mac|iPhone|iPad/.test(window.navigator.platform);

    function addTexts(input) {
        const texts = document.getElementById('paio-topbar-texts')?.dataset;
        if (!texts) {
            return;
        }
        input.placeholder = texts.search;
        input.title = texts.searchHelp;
        input.setAttribute('aria-label', texts.searchHelp);
        const button = document.getElementById('search_globals');
        if (button) {
            button.title = texts.searchHelp;
            button.setAttribute('aria-label', texts.searchHelp);
        }
    }

    function addHint(input) {
        const hint = document.createElement('kbd');
        hint.className = 'paio-search-hint';
        hint.textContent = IS_MAC ? 'Cmd + K' : 'Ctrl + K';
        // Screen readers get the shortcut from the attribute of the input.
        hint.setAttribute('aria-hidden', 'true');
        input.setAttribute('aria-keyshortcuts', IS_MAC ? 'Meta+K' : 'Control+K');
        input.parentElement.append(hint);
    }

    function start() {
        const input = document.getElementById('anySearchBox');
        if (!input) {
            return;
        }
        addTexts(input);
        addHint(input);
        document.addEventListener('paio-search', (event) => {
            if (input.offsetParent === null) {
                return; // Hidden: another start screen covers the main box.
            }
            event.preventDefault();
            window.focus(); // The focus may be in the frame of a tab.
            input.focus();
            input.select();
        });
    }

    // The page body does not exist yet when this file runs.
    document.addEventListener('DOMContentLoaded', start);
}());
