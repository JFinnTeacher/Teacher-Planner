<div class="page-head">
    <h1>Notes</h1>
    <form method="get" class="class-picker">
        <input type="hidden" name="page" value="notes">
        <span class="swatch" style="background: <?= e(colour_hex($class['colour'])) ?>"></span>
        <select name="class" onchange="this.form.submit()" aria-label="Class">
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $c['id'] === $class['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach ?>
        </select>
        <noscript><button>Show</button></noscript>
    </form>
</div>

<?php $tab = 'notes'; require __DIR__ . '/_class_tabs.php' ?>

<?php if (!$students): ?>
    <p class="muted">There are no students in this class yet. <a href="<?= e(url('classes', ['edit' => $class['id']])) ?>#students">Add them in Setup → Classes.</a></p>
<?php else: ?>
    <form method="post" class="card" data-autosave>
        <p class="muted small">
            Notes for <?= e($class['name']) ?> only. A student's general note (from the Students tab) is shown in grey under their name.
            <span class="autosave-hint">Notes save as you go.</span>
        </p>
        <table class="table notes">
            <thead>
                <tr><th>Student</th><th>Note for this class</th></tr>
            </thead>
            <tbody>
                <?php foreach ($students as $s): $name = $s['first_name'] . ' ' . $s['last_name']; ?>
                    <tr data-row="<?= (int) $s['id'] ?>">
                        <td>
                            <?= student_link($s, $class['id']) ?>
                            <?php if ($s['general_note'] !== ''): ?><div class="muted small"><?= e($s['general_note']) ?></div><?php endif ?>
                        </td>
                        <td>
                            <textarea name="note[<?= (int) $s['id'] ?>]" rows="2" aria-label="Note about <?= e($name) ?> for this class"><?= e((string) $s['note']) ?></textarea>
                            <div class="muted small" id="updated-<?= (int) $s['id'] ?>" data-live><?= $s['updated'] ? 'Updated ' . e(date('j M Y', strtotime($s['updated']))) : '' ?></div>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
        <div class="buttons"><button class="primary">Save notes</button></div>
    </form>
<?php endif ?>
