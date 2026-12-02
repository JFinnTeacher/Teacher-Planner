<?php
// Projects and exams (see app/assessments.php): the list for a class, or one assessment's marks.
$day = fn(string $d) => $d === '' ? '' : date('D j M Y', strtotime($d));
$elementSummary = fn(array $els) => implode(' + ', array_map(fn($el) => $el['name'] . ' /' . fmt_number((float) $el['out_of']), $els));
?>
<div class="page-head">
    <h1><?= e($kind['heading']) ?></h1>
    <form method="get" class="class-picker">
        <input type="hidden" name="page" value="<?= e($page) ?>">
        <span class="swatch" style="background: <?= e(colour_hex($class['colour'])) ?>"></span>
        <select name="class" onchange="this.form.submit()" aria-label="Class">
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $c['id'] === $class['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach ?>
        </select>
        <noscript><button>Show</button></noscript>
    </form>
</div>

<?php $tab = $page; require __DIR__ . '/_class_tabs.php' ?>
<?php require __DIR__ . '/_errors.php' ?>

<?php if ($assessment === null): ?>

    <?php if ($list): ?>
        <div class="card table-scroll">
            <table class="table">
                <thead>
                    <tr><th><?= e(ucfirst($kind['one'])) ?></th><th>Date</th><th>Marked out of</th><th>Fully marked</th><th>Class average</th><?php if ($kind['feedback']): ?><th>Feedback given</th><?php endif ?></tr>
                </thead>
                <tbody>
                    <?php foreach ($list as $a): ?>
                        <tr>
                            <td><a href="<?= e(url($page, ['class' => $class['id'], 'a' => $a['id']])) ?>"><?= e($a['title']) ?></a></td>
                            <td><?= e($day($a['date'])) ?></td>
                            <td>
                                <?= e(fmt_number((float) $a['out_of'])) ?>
                                <?php if (count($a['elements']) > 1): ?><span class="muted small">(<?= e($elementSummary($a['elements'])) ?>)</span><?php endif ?>
                            </td>
                            <td><?= (int) $a['complete'] ?> / <?= count($students) ?></td>
                            <td><?= e($a['average']) ?></td>
                            <?php if ($kind['feedback']): ?><td><?= (int) $a['feedback'] ?> / <?= count($students) ?></td><?php endif ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
            </table>
        </div>
    <?php else: ?>
        <p class="muted">No <?= e(strtolower($kind['heading'])) ?> recorded for <?= e($class['name']) ?> yet.</p>
    <?php endif ?>

    <form method="post" class="card">
        <h2>New <?= e($kind['one']) ?></h2>
        <?php $setupButton = 'Add ' . $kind['one']; require __DIR__ . '/_assessment_setup.php' ?>
    </form>

<?php else: ?>

    <p><a href="<?= e(url($page, ['class' => $class['id']])) ?>">‹ All <?= e(strtolower($kind['heading'])) ?> for <?= e($class['name']) ?></a></p>

    <?php if (!$students): ?>
        <p class="muted">There are no students in this class yet. <a href="<?= e(url('students', ['class' => $class['id']])) ?>">Add them on the Students tab.</a></p>
    <?php else: ?>
        <?php $errors = $markErrors; require __DIR__ . '/_errors.php' ?>
        <?php
        // Each student's result, worked out once for the summary cards and the rows.
        $results = [];
        $elementTotals = array_fill_keys(array_keys($elements), []);
        $percentages = [];
        $notIn = 0;
        $allAbsent = 0;
        foreach ($students as $s) {
            $saved = $marks[$s['id']] ?? [];
            $results[$s['id']] = $result = student_result($elements, $saved);
            foreach ($saved as $elId => $m) {
                if ($m !== ABSENT && isset($elementTotals[$elId])) $elementTotals[$elId][] = $m;
            }
            match (true) {
                $result === null => $notIn++,
                $result['percent'] === null => $allAbsent++,
                default => $percentages[] = $result['percent'],
            };
        }
        $pct = fn(?float $p) => $p === null ? '–' : round($p) . '%';
        $feedbackCount = count(array_intersect_key($feedback, array_column($students, null, 'id')));
        ?>
        <form method="post" class="card table-scroll" data-autosave>
            <h2><?= e($assessment['title']) ?></h2>
            <?php // The cards are worked out again in the browser as marks are typed (script below). ?>
            <div class="stats" id="marks-stats">
                <div class="stat">
                    <span class="stat-label">Average</span>
                    <span class="stat-value" data-stat="average"><?= $pct($percentages ? array_sum($percentages) / count($percentages) : null) ?></span>
                    <span class="stat-note" data-stat="marked"><?= count($percentages) ?> marked</span>
                </div>
                <div class="stat">
                    <span class="stat-label">Highest</span>
                    <span class="stat-value" data-stat="highest"><?= $pct($percentages ? max($percentages) : null) ?></span>
                </div>
                <div class="stat">
                    <span class="stat-label">Lowest</span>
                    <span class="stat-value" data-stat="lowest"><?= $pct($percentages ? min($percentages) : null) ?></span>
                </div>
                <div class="stat">
                    <span class="stat-label">Not in</span>
                    <span class="stat-value" data-stat="notin"><?= $notIn ?></span>
                    <span class="stat-note">without a mark<span data-stat="absent"><?= $allAbsent ? " · $allAbsent absent" : '' ?></span></span>
                </div>
                <?php if ($kind['feedback']): ?>
                    <div class="stat">
                        <span class="stat-label">Feedback given</span>
                        <span class="stat-value"><span data-stat="feedback"><?= $feedbackCount ?></span><span class="stat-of"> / <?= count($students) ?></span></span>
                    </div>
                <?php endif ?>
            </div>
            <p class="muted small">
                <?= $assessment['date'] !== '' ? e($day($assessment['date'])) . ' · ' : '' ?>
                Out of <?= e(fmt_number((float) $outOf)) ?><?= count($elements) > 1 ? ' (' . e($elementSummary($elements)) . ')' : '' ?>.
                Type <strong><?= ABSENT ?></strong> for absent: that part is left out of the student's total and percentage.
                Leave a mark blank if it isn't in yet; the total and percentage appear once every part is filled in.
                <span class="autosave-hint">Changes save as you go.</span>
            </p>
            <input type="hidden" name="action" value="marks">
            <table class="table results marks">
                <thead>
                    <tr>
                        <th>Student</th>
                        <?php foreach ($elements as $el): ?>
                            <th><?= e($el['name']) ?> <span class="muted small">/ <?= e(fmt_number((float) $el['out_of'])) ?></span></th>
                        <?php endforeach ?>
                        <?php if (count($elements) > 1): ?><th>Total <span class="muted small">/ <?= e(fmt_number((float) $outOf)) ?></span></th><?php endif ?>
                        <th>%</th>
                        <?php if ($kind['feedback']): ?>
                            <th><label><input type="checkbox" data-all="feedback" aria-label="Tick feedback given for everyone"> Feedback given</label></th>
                        <?php endif ?>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    foreach ($students as $s):
                        $saved = $marks[$s['id']] ?? [];
                        $result = $results[$s['id']];
                        // Total: blank until complete; "Absent" if absent for everything; otherwise out of the
                        // parts sat (the full total, unless absent for some).
                        $totalText = match (true) {
                            $result === null => '',
                            $result['percent'] === null => 'Absent',
                            default => fmt_number($result['total']) . ' / ' . fmt_number($result['out_of']),
                        };
                    ?>
                        <tr data-row="<?= (int) $s['id'] ?>">
                            <td><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
                            <?php foreach ($elements as $elId => $el):
                                $value = isset($typedMarks[$s['id']][$elId]) ? $typedMarks[$s['id']][$elId]
                                    : (!isset($saved[$elId]) ? '' : ($saved[$elId] === ABSENT ? ABSENT : fmt_number($saved[$elId]))); ?>
                                <td class="mark-cell"><input name="m[<?= (int) $s['id'] ?>][<?= (int) $elId ?>]" value="<?= e($value) ?>" class="mark<?= is_absent_text($value) ? ' absent' : '' ?>"
                                           data-max="<?= e(fmt_number((float) $el['out_of'])) ?>" aria-label="<?= e($el['name']) ?> mark for <?= e($s['first_name'] . ' ' . $s['last_name']) ?>, out of <?= e(fmt_number((float) $el['out_of'])) ?>"><span class="out-of" aria-hidden="true">/ <?= e(fmt_number((float) $el['out_of'])) ?></span></td>
                            <?php endforeach ?>
                            <?php if (count($elements) > 1): ?><td class="total"><?= e($totalText) ?></td><?php endif ?>
                            <?php // data-pct ('' = not complete, 'absent', or the exact %) feeds the summary cards. ?>
                            <td class="pct" data-pct="<?= $result === null ? '' : ($result['percent'] === null ? 'absent' : e((string) $result['percent'])) ?>">
                                <?php if ($result !== null && $result['percent'] === null): ?>
                                    <span class="pct-num">Absent</span>
                                <?php elseif ($result !== null): ?>
                                    <span class="pct-num"><?= round($result['percent']) ?>%</span><span class="bar" aria-hidden="true"><span style="width: <?= min(100, round($result['percent'])) ?>%"></span></span>
                                <?php endif ?>
                            </td>
                            <?php if ($kind['feedback']): ?>
                                <td><input type="checkbox" name="fb[<?= (int) $s['id'] ?>]" value="1" data-col="feedback" <?= isset($feedback[$s['id']]) ? 'checked' : '' ?>
                                           aria-label="Feedback given to <?= e($s['first_name'] . ' ' . $s['last_name']) ?>"></td>
                            <?php endif ?>
                        </tr>
                    <?php endforeach ?>
                </tbody>
                <?php if (count($elements) > 1): // the class's average % is in the cards; this shows each part's average mark ?>
                    <tfoot id="marks-foot" data-live>
                        <tr>
                            <th>Average mark</th>
                            <?php foreach ($elements as $elId => $el): $got = $elementTotals[$elId]; ?>
                                <td><?= $got ? e(fmt_number(round(array_sum($got) / count($got), 1))) : '' ?></td>
                            <?php endforeach ?>
                            <td></td><td></td>
                            <?php if ($kind['feedback']): ?><td></td><?php endif ?>
                        </tr>
                    </tfoot>
                <?php endif ?>
            </table>
            <div class="buttons"><button class="primary">Save<?= $kind['feedback'] ? '' : ' marks' ?></button></div>
        </form>
    <?php endif ?>

    <form method="post" class="card">
        <h2>Set-up</h2>
        <p class="muted small">Rename it, change its date, or add, rename or remove elements. Removing an element deletes its marks.</p>
        <?php $setupButton = 'Save set-up'; require __DIR__ . '/_assessment_setup.php' ?>
        <div class="buttons">
            <button name="action" value="delete" class="danger" formnovalidate
                    onclick="return confirm('Delete this <?= e($kind['one']) ?> and all its marks?')">Delete <?= e($kind['one']) ?></button>
        </div>
    </form>

    <script>
        // Work out each student's total and percentage as marks are typed, the same way the server does:
        // absent parts (A) are left out; nothing shows until every part is filled in.
        (function () {
            var table = document.querySelector('table.marks');
            if (!table) return;
            var round2 = function (n) { return String(Math.round(n * 100) / 100); };
            // The tick box in a column heading ticks or unticks that whole column.
            table.querySelectorAll('[data-all]').forEach(function (all) {
                all.addEventListener('change', function () {
                    table.querySelectorAll('[data-col="' + all.dataset.all + '"]').forEach(function (box) {
                        if (box.checked !== all.checked) { box.checked = all.checked; box.dispatchEvent(new Event('change', { bubbles: true })); }
                    });
                });
            });
            table.addEventListener('input', function (event) {
                if (!event.target.classList.contains('mark')) return; // tick boxes fire input too
                var row = event.target.closest('tr');
                var total = 0, outOf = 0, absent = 0, complete = true;
                row.querySelectorAll('input.mark').forEach(function (input) {
                    var text = input.value.trim().replace(',', '.');
                    var isAbsent = ['a', 'abs', 'absent'].indexOf(text.toLowerCase()) !== -1;
                    var mark = Number(text);
                    var bad = text !== '' && !isAbsent && (isNaN(mark) || mark < 0 || mark > parseFloat(input.dataset.max));
                    input.classList.toggle('bad', bad);
                    input.classList.toggle('absent', isAbsent);
                    if (isAbsent) absent++;
                    else if (text === '' || bad) complete = false;
                    else { total += mark; outOf += parseFloat(input.dataset.max); }
                });
                var allAbsent = complete && outOf === 0;
                var totalCell = row.querySelector('.total');
                if (totalCell) {
                    totalCell.textContent = !complete ? '' : allAbsent ? 'Absent'
                        : round2(total) + ' / ' + round2(outOf);
                }
                var cell = row.querySelector('.pct');
                cell.dataset.pct = !complete ? '' : allAbsent ? 'absent' : String(total / outOf * 100);
                drawPct(cell);
                updateStats();
            });
            table.addEventListener('change', function (event) {
                if (event.target.dataset.col === 'feedback') updateStats();
            });

            // A row's percentage, with a bar, from its data-pct (same as the server draws it).
            function drawPct(cell) {
                var p = cell.dataset.pct;
                cell.textContent = '';
                if (p === '') return;
                var num = document.createElement('span');
                num.className = 'pct-num';
                num.textContent = p === 'absent' ? 'Absent' : Math.round(Number(p)) + '%';
                cell.append(num);
                if (p === 'absent') return;
                var bar = document.createElement('span'), fill = document.createElement('span');
                bar.className = 'bar';
                bar.setAttribute('aria-hidden', 'true');
                fill.style.width = Math.min(100, Math.round(Number(p))) + '%';
                bar.append(fill);
                cell.append(bar);
            }

            // The summary cards above the grid, from every row's percentage and feedback tick.
            function updateStats() {
                var stats = document.getElementById('marks-stats');
                if (!stats) return;
                var pcts = [], notIn = 0, absent = 0;
                table.querySelectorAll('tbody .pct').forEach(function (cell) {
                    var p = cell.dataset.pct;
                    if (p === '') notIn++;
                    else if (p === 'absent') absent++;
                    else pcts.push(Number(p));
                });
                var set = function (name, text) {
                    var el = stats.querySelector('[data-stat="' + name + '"]');
                    if (el) el.textContent = text;
                };
                var pct = function (n) { return pcts.length ? Math.round(n) + '%' : '–'; };
                set('average', pct(pcts.reduce(function (a, b) { return a + b; }, 0) / pcts.length));
                set('highest', pct(Math.max.apply(null, pcts)));
                set('lowest', pct(Math.min.apply(null, pcts)));
                set('marked', pcts.length + ' marked');
                set('notin', String(notIn));
                set('absent', absent ? ' · ' + absent + ' absent' : '');
                set('feedback', String(table.querySelectorAll('[data-col="feedback"]:checked').length));
            }
        })();
    </script>

<?php endif ?>
