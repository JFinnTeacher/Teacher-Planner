// Autosave for the record grids (homework, projects, exams, CBAs, notes): a form marked data-autosave
// saves a student's row as soon as something in it changes, instead of waiting for a Save button.
//
// How: each row is a <tr data-row="student id">. A save posts the form's own hidden fields plus that
// one row, with rows[] = its id, to the same page (app/bootstrap.php posted_rows()), so only that row
// is written. The page answers as it does for a normal post: a redirect means saved; anything else is
// the page shown again with its "Not saved" errors. Rows save one at a time, in order.
// Without JavaScript the form keeps its Save button and saves every row at once.
(function () {
    function start(form) {
        var queue = [];       // rows waiting to save, oldest first
        var busy = false;     // a save is on its way
        var failed = [];      // rows whose last save didn't go through
        var timers = {};      // typing pauses, per row

        form.classList.add('autosave-on');
        var status = document.createElement('p');
        status.className = 'autosave-status small';
        status.setAttribute('role', 'status');
        var buttons = form.querySelector('.buttons');
        if (buttons) {
            buttons.hidden = true;
            buttons.after(status);
        } else {
            form.append(status);
        }

        function show(text, kind) {
            status.textContent = text;
            status.className = 'autosave-status small' + (kind ? ' ' + kind : '');
        }

        // The row's fields as they'd be posted, to tell whether anything really changed.
        function snapshot(row) {
            return Array.prototype.map.call(row.querySelectorAll('[name]'), function (el) {
                return el.name + '=' + ((el.type === 'checkbox' || el.type === 'radio') ? el.checked : el.value);
            }).join('&');
        }
        form.querySelectorAll('[data-row]').forEach(function (row) { row.dataset.saved = snapshot(row); });

        function add(row) {
            clearTimeout(timers[row.dataset.row]);
            if (snapshot(row) === row.dataset.saved && failed.indexOf(row) === -1) return;
            if (queue.indexOf(row) === -1) queue.push(row);
            next();
        }

        function next() {
            if (busy || !queue.length) return;
            var row = queue.shift();
            var sent = snapshot(row);
            var data = new FormData();
            Array.prototype.forEach.call(form.elements, function (el) {
                if (!el.name || el.disabled) return;
                var inRow = el.closest('[data-row]');
                if (inRow && inRow !== row) return;
                if ((el.type === 'checkbox' || el.type === 'radio') && !el.checked) return;
                data.append(el.name, el.value);
            });
            data.append('rows[]', row.dataset.row);

            busy = true;
            row.classList.add('saving');
            show('Saving…');
            fetch(location.href, { method: 'POST', body: data, credentials: 'same-origin' })
                .then(function (res) {
                    return res.text().then(function (html) { return { saved: res.ok && res.redirected, html: html }; });
                })
                .then(function (result) {
                    var page = new DOMParser().parseFromString(result.html, 'text/html');
                    if (result.saved) {
                        row.dataset.saved = sent;
                        forget(row);
                        refresh(page);
                    } else {
                        remember(row);
                        var errors = Array.prototype.map.call(page.querySelectorAll('.result.fail li'), function (li) { return li.textContent; });
                        status.dataset.error = 'Not saved: ' + (errors.join(' ') || 'something went wrong. Reload the page and try again.');
                    }
                })
                .catch(function () {
                    // Usually the connection: keep the row and try again with the next change.
                    remember(row);
                    status.dataset.error = 'Not saved: can\'t reach the server. Your changes are still on screen and will be saved with your next change.';
                })
                .finally(function () {
                    busy = false;
                    row.classList.remove('saving');
                    if (failed.length) {
                        show(status.dataset.error, 'fail');
                    } else if (!queue.length) {
                        show('All changes saved.', 'ok');
                    }
                    // A failed row's retry waits for the next change, so a bad mark can't loop.
                    if (queue.length) next();
                });
        }

        function remember(row) {
            row.classList.add('unsaved');
            if (failed.indexOf(row) === -1) failed.push(row);
        }
        function forget(row) {
            row.classList.remove('unsaved');
            failed = failed.filter(function (r) { return r !== row; });
        }

        // Swap in the new versions of totals and dates worked out by the server (marked data-live).
        function refresh(page) {
            form.querySelectorAll('[data-live][id]').forEach(function (el) {
                var fresh = page.getElementById(el.id);
                if (fresh) el.replaceWith(document.importNode(fresh, true));
            });
        }

        // Tick boxes and drop-downs save at once; typing saves after a short pause or on leaving the box.
        form.addEventListener('change', function (event) {
            var row = event.target.closest('[data-row]');
            if (!row) return;
            add(row);
            failed.slice().forEach(function (r) { if (r !== row) add(r); });
        });
        form.addEventListener('input', function (event) {
            var row = event.target.closest('[data-row]');
            if (!row || event.target.type === 'checkbox' || event.target.tagName === 'SELECT') return;
            show('Unsaved changes…');
            clearTimeout(timers[row.dataset.row]);
            timers[row.dataset.row] = setTimeout(function () { add(row); }, 1200);
        });
        // Enter in a mark box would post the whole form and reload the page: save the row instead.
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            var row = document.activeElement && document.activeElement.closest('[data-row]');
            if (row) add(row);
        });
        // Warn before leaving with something not saved yet.
        window.addEventListener('beforeunload', function (event) {
            var waiting = busy || queue.length || failed.length || Object.keys(timers).some(function (id) {
                var row = form.querySelector('[data-row="' + id + '"]');
                return row && snapshot(row) !== row.dataset.saved;
            });
            if (waiting) {
                event.preventDefault();
                event.returnValue = '';
            }
        });
    }

    document.querySelectorAll('form[data-autosave]').forEach(start);
})();
