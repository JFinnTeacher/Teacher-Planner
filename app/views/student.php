<?php
// One student's record: see app/pages/student.php.
$name = trim($student['first_name'] . ' ' . $student['last_name']);
$day = fn(string $d) => $d === '' ? '' : date('j M Y', strtotime($d));
$kinds = ['project' => 'Projects', 'exam' => 'Exams'];
?>
<div class="page-head">
    <h1><?= e($name) ?></h1>
    <?php if ($student['archived']): ?><span class="muted">Archived (has left the school)</span><?php endif ?>
</div>

<?php require __DIR__ . '/_errors.php' ?>

<?php if (count($classes) > 1): ?>
    <nav class="student-jump" aria-label="Jump to a class">
        <?php foreach ($classes as $c): ?>
            <a href="#class-<?= (int) $c['id'] ?>"><span class="swatch" style="background: <?= e(colour_hex($c['colour'])) ?>"></span><?= e($c['name']) ?></a>
        <?php endforeach ?>
    </nav>
<?php endif ?>

<form method="post" class="card" data-autosave>
    <div data-row="general">
        <label class="student-note-label">General note <span class="muted small">(the same note as on the Students tab, for every class)</span>
            <textarea name="general" rows="1" class="student-note"><?= e($student['note']) ?></textarea>
        </label>
    </div>
    <div class="buttons"><button class="primary">Save note</button></div>
</form>

<?php if (!$classes): ?>
    <p class="muted">Not in any class, and no records.</p>
<?php endif ?>

<?php foreach ($classes as $c): $cid = (int) $c['id']; ?>
    <section class="card student-class" id="class-<?= $cid ?>" style="--class-colour: <?= e(colour_hex($c['colour'])) ?>">
        <h2>
            <?= e($c['name']) ?>
            <span class="muted small"><?= e(implode(' · ', array_filter([$c['subject'], $c['year_group']]))) ?></span>
            <?php if (!$c['member']): ?><span class="warn small">No longer in this class</span><?php endif ?>
        </h2>

        <?php foreach ($kinds as $kind => $heading): $list = $assessments[$cid][$kind]; $page = ASSESSMENT_KINDS[$kind]['page']; ?>
            <h3><a href="<?= e(url($page, ['class' => $cid])) ?>"><?= e($heading) ?></a></h3>
            <?php if (!$list): ?>
                <p class="muted small">None yet.</p>
            <?php else: ?>
                <div class="table-scroll">
                    <table class="table results student-results">
                        <thead>
                            <tr>
                                <th><?= e(ucfirst(ASSESSMENT_KINDS[$kind]['one'])) ?></th><th>Date</th><th>Marks</th><th>Total</th><th>%</th><th>Class average</th>
                                <?php if ($kind === 'project'): ?><th>Feedback</th><?php endif ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($list as $a): $r = $a['result']; ?>
                                <tr>
                                    <td><a href="<?= e(url($page, ['class' => $cid, 'a' => $a['id']])) ?>"><?= e($a['title']) ?></a></td>
                                    <td class="nowrap"><?= e($day($a['date'])) ?></td>
                                    <td class="small">
                                        <?php
                                        // Each element's mark, e.g. "Practical 30 / 40 · Written —"
                                        $parts = [];
                                        foreach ($a['elements'] as $elId => $el) {
                                            $m = $a['marks'][$elId] ?? null;
                                            $text = match (true) {
                                                $m === null => '–',
                                                $m === ABSENT => 'Absent',
                                                default => fmt_number($m) . ' / ' . fmt_number((float) $el['out_of']),
                                            };
                                            $parts[] = (count($a['elements']) > 1 ? $el['name'] . ' ' : '') . $text;
                                        }
                                        echo e(implode(' · ', $parts));
                                        ?>
                                    </td>
                                    <td class="total">
                                        <?= e(match (true) {
                                            $r === null => '',
                                            $r['percent'] === null => 'Absent',
                                            default => fmt_number($r['total']) . ' / ' . fmt_number($r['out_of']),
                                        }) ?>
                                    </td>
                                    <td class="pct">
                                        <?php if ($r === null): ?>
                                            <span class="muted small">Not in yet</span>
                                        <?php elseif ($r['percent'] !== null): ?>
                                            <span class="pct-num"><?= round($r['percent']) ?>%</span><span class="bar" aria-hidden="true"><span style="width: <?= min(100, round($r['percent'])) ?>%"></span></span>
                                        <?php endif ?>
                                    </td>
                                    <td class="muted"><?= $a['average'] === null ? '' : round($a['average']) . '%' ?></td>
                                    <?php if ($kind === 'project'): ?><td><?= $a['feedback'] ? '✓ Given' : '<span class="muted">Not yet</span>' ?></td><?php endif ?>
                                </tr>
                            <?php endforeach ?>
                        </tbody>
                    </table>
                </div>
            <?php endif ?>
        <?php endforeach ?>

        <?php if (has_cbas($c)): ?>
            <h3><a href="<?= e(url('cbas', ['class' => $cid])) ?>">CBAs</a></h3>
            <dl class="student-cbas">
                <?php foreach ([1, 2] as $cba): $d = $cbas[$cid][$cba] ?? null; ?>
                    <dt>CBA <?= $cba ?></dt>
                    <dd class="<?= $d === 'not_reported' ? 'cba-not-reported' : '' ?>"><?= $d ? e(CBA_DESCRIPTORS[$d]) : '<span class="muted">Not recorded</span>' ?></dd>
                <?php endforeach ?>
            </dl>
        <?php endif ?>

        <form method="post" data-autosave>
            <h3><label for="note-<?= $cid ?>">Note for <?= e($c['name']) ?></label></h3>
            <div data-row="<?= $cid ?>">
                <textarea id="note-<?= $cid ?>" name="note[<?= $cid ?>]" rows="2" class="student-note"><?= e((string) ($notes[$cid]['note'] ?? '')) ?></textarea>
                <div class="muted small" id="updated-<?= $cid ?>" data-live><?= !empty($notes[$cid]['updated']) ? 'Updated ' . e($day($notes[$cid]['updated'])) : '' ?></div>
            </div>
            <div class="buttons"><button class="primary">Save note</button></div>
        </form>
    </section>
<?php endforeach ?>

<form method="post" class="card" id="details">
    <h2>Details</h2>
    <div class="fields">
        <label>First name <input name="first_name" value="<?= e($details['first_name']) ?>" required></label>
        <label>Last name <input name="last_name" value="<?= e($details['last_name']) ?>"></label>
    </div>
    <p class="muted small">
        <?php if ($student['archived']): ?>
            Archived: hidden from class lists and import matching. Restore them if they come back.
        <?php elseif ($inAClass): ?>
            To archive a student who has left, first remove them from their classes (Setup → Classes → Edit).
        <?php else: ?>
            In no class. Archive them if they've left the school: their records are kept.
        <?php endif ?>
        Deleting removes the student and all their records for good.
    </p>
    <div class="buttons">
        <button name="action" value="details" class="primary">Save name</button>
        <?php if ($student['archived']): ?>
            <button name="action" value="restore" formnovalidate>Restore</button>
        <?php elseif (!$inAClass): ?>
            <button name="action" value="archive" formnovalidate>Archive</button>
        <?php endif ?>
        <button name="action" value="delete" class="danger" formnovalidate
                onclick="return confirm('Delete <?= e(addslashes($name)) ?> for good? This removes them from every class, with all their marks and notes, and cannot be undone.')">Delete for good</button>
    </div>
</form>
