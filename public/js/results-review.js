/**
 * Opens the results table with the values in view (interface/orders/orders_results.php).
 *
 * In a narrow window the table is wider than the page and the value column would start out of
 * view, next to a button that signs the results. The table scrolls only as far as needed, and
 * never so far that the name column, which stays at the left, covers the abnormal flag.
 *
 * @package OpenEMR\Modules\PahoLoginTheme
 * @license GNU General Public License 3
 */
(() => {
    'use strict';

    const MARGIN = 4; // CSS pixels between the longest value and the edge

    function showValues() {
        const table = document.querySelector('form > .table-hover');
        const all = (name) => [...(table?.querySelectorAll(`[name^="form_result_${name}["]:not([type="hidden"])`) ?? [])];
        const [names, flags, values] = ['text', 'abnormal', 'result'].map(all);
        if (names.length === 0 || flags.length === 0 || values.length === 0) {
            return;
        }
        const edge = table.getBoundingClientRect();
        const needed = Math.max(...values.map((e) => e.getBoundingClientRect().right)) + MARGIN - edge.right;
        const allowed = flags[0].getBoundingClientRect().left - edge.left - names[0].closest('td').offsetWidth;
        table.scrollLeft = Math.max(0, Math.min(needed, allowed));
    }

    window.addEventListener('load', showValues);
})();
