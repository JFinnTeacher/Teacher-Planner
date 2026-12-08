<?php
// A class's students on its set-up screen (Classes → Edit): the only place students are added to a class
// or taken out of it. Needs $form (the class), $students, $others, $new, $preview and $studentErrors.
?>
<h2 id="students" class="section-head">Students in <?= e($form['name']) ?></h2>
<?php $errors = $studentErrors; require __DIR__ . '/_errors.php' ?>

<?php if ($preview !== null): ?>

    <form method="post" class="card">
        <h2>Check before adding to <?= e($form['name']) ?></h2>
        <p class="muted">Fix any names here, and untick anyone you don't want. Where a name matches a student you already have, choose whether it's the same person. Nothing is saved until you press Add.</p>
        <table class="table">
            <thead>
                <tr><th>Add</th><th>First name</th><th>Last name</th><th>Note</th><th>Student</th></tr>
            </thead>
            <tbody>
                <?php foreach ($preview as $i => $r): $n = "rows[$i]"; ?>
                    <tr class="<?= $r['include'] ? '' : 'excluded' ?>">
                        <td><input type="checkbox" name="<?= $n ?>[include]" value="1" <?= $r['include'] ? 'checked' : '' ?>></td>
                        <td><input name="<?= $n ?>[first_name]" value="<?= e($r['first_name']) ?>"></td>
                        <td><input name="<?= $n ?>[last_name]" value="<?= e($r['last_name']) ?>"></td>
                        <td><input name="<?= $n ?>[note]" value="<?= e($r['note']) ?>"></td>
                        <td>
                            <?php if ($r['status']): ?>
                                <span class="warn small"><?= e($r['status']) ?></span>
                                <input type="hidden" name="<?= $n ?>[match]" value="new">
                            <?php elseif ($r['matches']): ?>
                                <select name="<?= $n ?>[match]">
                                    <?php foreach ($r['matches'] as $m): ?>
                                        <option value="<?= (int) $m['id'] ?>" <?= $r['match'] === (string) $m['id'] ? 'selected' : '' ?>>
                                            Existing<?= $m['classes'] !== '' ? ' (in ' . e($m['classes']) . ')' : '' ?>
                                        </option>
                                    <?php endforeach ?>
                                    <option value="new" <?= $r['match'] === 'new' ? 'selected' : '' ?>>New student, same name</option>
                                </select>
                            <?php else: ?>
                                <span class="muted small">New</span>
                                <input type="hidden" name="<?= $n ?>[match]" value="new">
                            <?php endif ?>
                        </td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
        <div class="buttons">
            <button name="action" value="import" class="primary">Add ticked students</button>
            <button name="action" value="swap">Swap first and last names</button>
            <a class="button" href="<?= e(url('classes', ['edit' => $form['id']])) ?>#students">Cancel</a>
        </div>
    </form>

<?php else: ?>

    <form method="post" class="card">
        <h2><?= count($students) ?> student<?= count($students) === 1 ? '' : 's' ?></h2>
        <table class="table">
            <thead>
                <tr><th>First name</th><th>Last name</th><th>Note</th><th>Also in</th><th>Remove</th></tr>
            </thead>
            <tbody>
                <?php foreach ($students as $s): $n = 'students[' . (int) $s['id'] . ']'; ?>
                    <tr>
                        <td><input name="<?= $n ?>[first_name]" value="<?= e($s['first_name']) ?>" required></td>
                        <td><input name="<?= $n ?>[last_name]" value="<?= e($s['last_name']) ?>"></td>
                        <td class="wide"><input name="<?= $n ?>[note]" value="<?= e($s['note']) ?>"></td>
                        <td class="muted small"><?= $s['classes'] !== '' ? e($s['classes']) : '–' ?></td>
                        <td><input type="checkbox" name="<?= $n ?>[remove]" value="1" <?= !empty($s['remove']) ? 'checked' : '' ?>
                                   aria-label="Remove <?= e(trim($s['first_name'] . ' ' . $s['last_name'])) ?>" title="Remove from this class (they stay in your list)"></td>
                    </tr>
                <?php endforeach ?>
                <tr class="new-row">
                    <td><input name="new[first_name]" value="<?= e($new['first_name']) ?>" placeholder="New student…"></td>
                    <td><input name="new[last_name]" value="<?= e($new['last_name']) ?>"></td>
                    <td class="wide"><input name="new[note]" value="<?= e($new['note']) ?>"></td>
                    <td></td><td></td>
                </tr>
            </tbody>
        </table>
        <p class="muted small">Removing a student only takes them out of this class: they stay in your list, with their records. To archive or delete a student, open them from the Students list.</p>
        <div class="buttons"><button name="action" value="save_students" class="primary">Save students</button></div>
    </form>

    <?php if ($others): ?>
        <form method="post" class="card">
            <h2>Add an existing student</h2>
            <p class="muted">Someone already in your list, e.g. from another class.</p>
            <div class="inline-field">
                <select name="student_id" aria-label="Student">
                    <?php foreach ($others as $s): ?>
                        <option value="<?= (int) $s['id'] ?>"><?= e(trim($s['last_name'] . ', ' . $s['first_name'], ', ')) ?><?= $s['classes'] !== '' ? ' (' . e($s['classes']) . ')' : '' ?></option>
                    <?php endforeach ?>
                </select>
                <button name="action" value="add_existing" class="primary">Add to <?= e($form['name']) ?></button>
            </div>
        </form>
    <?php endif ?>

    <form method="post" enctype="multipart/form-data" class="card">
        <h2>Add several at once</h2>
        <p class="muted">Paste from Excel or a list, one student per line, or choose a CSV file. You'll see a preview before anything is added. Names you already have are matched, not duplicated.</p>
        <textarea name="list" rows="8" placeholder="Aoife Murphy&#10;Murphy, Aoife&#10;First name [tab] Last name [tab] Note"></textarea>
        <p class="small muted">
            Columns are worked out from a header row (e.g. <em>First name, Surname, Note</em>).
            Without one, they're read as first name, last name, note. A single column of full names is split for you.
        </p>
        <label class="inline-field">CSV file <input type="file" name="file" accept=".csv,.txt,text/csv,text/plain"></label>
        <div class="buttons"><button name="action" value="preview" class="primary">Preview</button></div>
    </form>

<?php endif ?>
