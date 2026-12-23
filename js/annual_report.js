// Annual report: year, notes on or off, print
(function () {
    'use strict';

    const year = document.getElementById('year');
    if (!year) return; // nothing to report yet

    year.addEventListener('change', () => year.form.submit());
    document.getElementById('print-report').addEventListener('click', () => window.print());

    const notes = document.getElementById('show-notes');
    if (!notes) return;
    const showNotes = () => document.querySelectorAll('[data-note]').forEach(cell => { cell.hidden = !notes.checked; });
    notes.addEventListener('change', showNotes);
    showNotes();
    window.addEventListener('pageshow', showNotes); // the browser may restore the checkbox
})();
