/**
 * Ctrl+K, or Cmd+K on Mac, asks the main screen to put the cursor in the patient search. Runs on
 * the main screen and on every page inside a tab.
 *
 * The key keeps its normal use when:
 * - the page already used it, as the eye form does;
 * - the focus is in a rich text editor;
 * - a dialog is open, because the search is behind it;
 * - the main screen has no search, or no PAIO top bar.
 *
 * On Mac, Ctrl+K in a text field deletes to the end of the line and is left alone.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */
(function () {
    'use strict';

    const IS_MAC = /Mac|iPhone|iPad/.test(window.navigator.platform);
    const MAX_FRAME_DEPTH = 10;

    function isShortcut(event) {
        const modifier = IS_MAC ? event.metaKey && !event.ctrlKey : event.ctrlKey && !event.metaKey;
        return modifier && !event.altKey && !event.shiftKey && event.key?.toLowerCase() === 'k';
    }

    /** True in an editable area, and in the text fields of CKEditor, such as its link panel. */
    function isInEditor(event) {
        const element = event.composedPath()[0];
        return document.designMode === 'on'
            || (element instanceof HTMLElement && (element.isContentEditable || element.closest('.ck') !== null));
    }

    /**
     * The main screen window, or null when a dialog is open on the way to it or when another site
     * holds OpenEMR in a frame: frameElement is null there too, and the window is not the top one.
     */
    function mainWindow() {
        let current = window;
        for (let depth = 0; depth < MAX_FRAME_DEPTH; depth += 1) {
            if (current.document.querySelector('.modal.show') !== null) {
                return null;
            }
            if (current.frameElement === null) {
                return current === window.top ? current : null;
            }
            current = current.parent;
        }
        return null;
    }

    function askForSearch(event) {
        if (event.defaultPrevented || !isShortcut(event) || isInEditor(event)) {
            return;
        }
        const main = mainWindow();
        if (main === null) {
            return;
        }
        const request = new main.CustomEvent('paio-search', { cancelable: true });
        const taken = !main.document.dispatchEvent(request);
        if (taken) {
            event.preventDefault();
        }
    }

    // On window and in the bubble phase, so the handlers of the page come first. Some pages load
    // this file twice; the second call finds the key already used.
    window.addEventListener('keydown', askForSearch);
}());
