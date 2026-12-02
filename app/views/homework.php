<?php
// 'YYYY-MM-DD' as 'Wed 2 Dec'
$day = fn(string $d) => $d === '' ? '' : date('D j M', strtotime($d));
?>
<div class="page-head">
    <h1>Homework</h1>
    <form method="get" class="class-picker">
        <input type="hidden" name="page" value="homework">
        <span class="swatch" style="background: <?= e(colour_hex($class['colour'])) ?>"></span>
        <select name="class" onchange="this.form.submit()" aria-label="Class">
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $c['id'] === $class['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach ?>
        </select>
        <noscript><button>Show</button></noscript>
    </form>
</div>

<?php $tab = 'homework'; require __DIR__ . '/_class_tabs.php' ?>
<?php require __DIR__ . '/_errors.php' ?>

<?php if ($hw === null): ?>

    <?php if ($list): ?>
        <div class="card table-scroll">
            <table class="table">
                <thead>
                    <tr><th>Homework</th><th>Set</th><th>Due</th><th>Done</th><th>Feedback given</th><th>Average mark</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($list as $h): ?>
                        <tr>
                            <td><a href="<?= e(url('homework', ['class' => $class['id'], 'hw' => $h['id']])) ?>"><?= e($h['title']) ?></a></td>
                            <td><?= e($day($h['set_date'])) ?></td>
                            <td><?= e($day($h['due_date'])) ?></td>
                            <td><?= (int) $h['done_count'] ?> / <?= (int) $studentCount ?></td>
                            <td><?= (int) $h['feedback_count'] ?></td>
                            <td><?= $h['average_mark'] === null ? '' : e(number_format((float) $h['average_mark'], 1)) . ' / ' . HOMEWORK_MARK_MAX ?></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="muted">No homework recorded for <?= e($class['name']) ?> yet.</p>
    <?php endif ?>

    <form method="post" class="card">
        <h2>Set homework</h2>
        <input type="hidden" name="action" value="add">
        <div class="fields">
            <label>Title <input name="title" value="<?= e($new['title']) ?>" required placeholder="e.g. Exercise 3.2"></label>
            <label>Set on <input type="date" name="set_date" value="<?= e($new['set_date']) ?>" required></label>
            <label>Due <input type="date" name="due_date" value="<?= e($new['due_date']) ?>"></label>
        </div>
        <div class="buttons"><button class="primary">Add homework</button></div>
    </form>

<?php else: ?>

    <p><a href="<?= e(url('homework', ['class' => $class['id']])) ?>">‹ All homework for <?= e($class['name']) ?></a></p>

    <?php if (!$students): ?>
        <p class="muted">There are no students in this class yet. <a href="<?= e(url('students', ['class' => $class['id']])) ?>">Add them on the Students tab.</a></p>
    <?php else: ?>
        <?php
        // Summary cards (worked out again in the browser as ticks and marks change; script below).
        $rowOf = fn($s) => $results[$s['id']] ?? ['done' => 0, 'mark' => '', 'feedback_given' => 0];
        $doneCount = count(array_filter($students, fn($s) => $rowOf($s)['done']));
        $markList = array_values(array_filter(array_map(fn($s) => $rowOf($s)['mark'], $students), fn($m) => $m !== ''));
        $fbCount = count(array_filter($students, fn($s) => $rowOf($s)['feedback_given']));
        ?>
        <form method="post" class="card" data-autosave>
            <h2><?= e($hw['title']) ?></h2>
            <div class="stats" id="homework-stats">
                <div class="stat">
                    <span class="stat-label">Done</span>
                    <span class="stat-value"><span data-stat="done"><?= $doneCount ?></span><span class="stat-of"> / <?= count($students) ?></span></span>
                </div>
                <div class="stat">
                    <span class="stat-label">Not done</span>
                    <span class="stat-value" data-stat="notdone"><?= count($students) - $doneCount ?></span>
                </div>
                <div class="stat">
                    <span class="stat-label">Average mark</span>
                    <span class="stat-value"><span data-stat="average"><?= $markList ? e(number_format(array_sum(array_map('intval', $markList)) / count($markList), 1)) : '–' ?></span><span class="stat-of"> / <?= HOMEWORK_MARK_MAX ?></span></span>
                    <span class="stat-note" data-stat="marked"><?= count($markList) ?> marked</span>
                </div>
                <div class="stat">
                    <span class="stat-label">Feedback given</span>
                    <span class="stat-value"><span data-stat="feedback"><?= $fbCount ?></span><span class="stat-of"> / <?= count($students) ?></span></span>
                </div>
            </div>
            <p class="muted small">Set <?= e($day($hw['set_date'])) ?><?= $hw['due_date'] !== '' ? ' · due ' . e($day($hw['due_date'])) : '' ?>. A mark counts as done. <span class="autosave-hint">Changes save as you go.</span></p>
            <input type="hidden" name="action" value="results">
            <table class="table results">
                <thead>
                    <tr>
                        <th>Student</th>
                        <th><label><input type="checkbox" data-all="done" aria-label="Tick everyone as done"> Done</label></th>
                        <th>Mark / <?= HOMEWORK_MARK_MAX ?></th>
                        <th><label><input type="checkbox" data-all="feedback_given" aria-label="Tick feedback given for everyone"> Feedback given</label></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($students as $s): $r = $results[$s['id']] ?? ['done' => 0, 'mark' => '', 'feedback_given' => 0]; $n = "r[{$s['id']}]"; ?>
                        <tr data-row="<?= (int) $s['id'] ?>">
                            <td><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
                            <td><input type="checkbox" name="<?= $n ?>[done]" value="1" data-col="done" <?= $r['done'] ? 'checked' : '' ?> aria-label="Done"></td>
                            <td><input type="number" name="<?= $n ?>[mark]" value="<?= e((string) $r['mark']) ?>" min="0" max="<?= HOMEWORK_MARK_MAX ?>" step="1" class="mark" aria-label="Mark out of <?= HOMEWORK_MARK_MAX ?>"></td>
                            <td><input type="checkbox" name="<?= $n ?>[feedback_given]" value="1" data-col="feedback_given" <?= $r['feedback_given'] ? 'checked' : '' ?> aria-label="Feedback given"></td>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
            <div class="buttons"><button class="primary">Save</button></div>
        </form>
    <?php endif ?>

    <form method="post" class="card">
        <h2>Details</h2>
        <input type="hidden" name="action" value="details">
        <div class="fields">
            <label>Title <input name="title" value="<?= e($hw['title']) ?>" required></label>
            <label>Set on <input type="date" name="set_date" value="<?= e($hw['set_date']) ?>" required></label>
            <label>Due <input type="date" name="due_date" value="<?= e($hw['due_date']) ?>"></label>
        </div>
        <div class="buttons">
            <button>Save details</button>
            <button name="action" value="delete" class="danger" formnovalidate
                    onclick="return confirm('Delete this homework and everything recorded for it?')">Delete homework</button>
        </div>
    </form>

    <script>
        // The tick box in a column heading ticks or unticks that whole column.
        document.querySelectorAll('[data-all]').forEach(function (all) {
            all.addEventListener('change', function () {
                document.querySelectorAll('[data-col="' + all.dataset.all + '"]').forEach(function (box) {
                    if (box.checked !== all.checked) { box.checked = all.checked; box.dispatchEvent(new Event('change', { bubbles: true })); }
                });
            });
        });
        // Typing a mark ticks Done, to match how it's saved.
        document.querySelectorAll('.results .mark').forEach(function (mark) {
            mark.addEventListener('input', function () {
                if (mark.value !== '') mark.closest('tr').querySelector('[data-col="done"]').checked = true;
            });
        });
        // Keep the summary cards in step with the grid.
        (function () {
            var stats = document.getElementById('homework-stats'), table = document.querySelector('table.results');
            if (!stats || !table) return;
            var set = function (name, text) { stats.querySelector('[data-stat="' + name + '"]').textContent = text; };
            function update() {
                var rows = table.querySelectorAll('tbody tr'), done = 0, feedback = 0, marks = [];
                rows.forEach(function (row) {
                    var mark = row.querySelector('.mark').value.trim();
                    if (row.querySelector('[data-col="done"]').checked || mark !== '') done++;
                    if (row.querySelector('[data-col="feedback_given"]').checked) feedback++;
                    if (mark !== '' && !isNaN(Number(mark))) marks.push(Number(mark));
                });
                set('done', String(done));
                set('notdone', String(rows.length - done));
                set('average', marks.length ? (marks.reduce(function (a, b) { return a + b; }, 0) / marks.length).toFixed(1) : '–');
                set('marked', marks.length + ' marked');
                set('feedback', String(feedback));
            }
            table.addEventListener('input', update);
            table.addEventListener('change', update);
        })();
    </script>

<?php endif ?>
