<div class="page-head">
    <h1>Students</h1>
    <form method="get" class="class-picker">
        <input type="hidden" name="page" value="students">
        <?php if ($class): ?>
            <span class="swatch" style="background: <?= e(colour_hex($class['colour'])) ?>"></span>
        <?php endif ?>
        <select name="class" onchange="this.form.submit()" aria-label="Class">
            <?php foreach ($classes as $c): ?>
                <option value="<?= (int) $c['id'] ?>" <?= $class && $c['id'] === $class['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach ?>
            <option value="all" <?= $showAll ? 'selected' : '' ?>>All students</option>
        </select>
        <noscript><button>Show</button></noscript>
    </form>
</div>

<?php require __DIR__ . '/_errors.php' ?>

<?php if ($preview !== null): ?>

    <form method="post" class="card">
        <h2>Check before adding to <?= e($class['name']) ?></h2>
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
            <a class="button" href="<?= e(url('students', ['class' => $class['id']])) ?>">Cancel</a>
        </div>
    </form>

<?php else: ?>

    <form method="post" class="card">
        <h2>
            <?= $showAll ? 'All students' : e($class['name']) ?>
            <span class="muted small"><?= count($students) ?> student<?= count($students) === 1 ? '' : 's' ?></span>
        </h2>
        <?php if ($showAll): ?>
            <p class="muted small">Everyone in your list. Deleting a student here removes them from every class for good.</p>
        <?php endif ?>
        <table class="table">
            <thead>
                <tr>
                    <th>First name</th><th>Last name</th><th>Note</th>
                    <th><?= $showAll ? 'Classes' : 'Also in' ?></th>
                    <th><?= $showAll ? 'Delete' : 'Remove' ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($students as $s): $n = 'students[' . (int) $s['id'] . ']'; ?>
                    <tr>
                        <td><input name="<?= $n ?>[first_name]" value="<?= e($s['first_name']) ?>" required></td>
                        <td><input name="<?= $n ?>[last_name]" value="<?= e($s['last_name']) ?>"></td>
                        <td class="wide"><input name="<?= $n ?>[note]" value="<?= e($s['note']) ?>"></td>
                        <td class="muted small"><?= $s['classes'] !== '' ? e($s['classes']) : '–' ?></td>
                        <td><input type="checkbox" name="<?= $n ?>[remove]" value="1" <?= !empty($s['remove']) ? 'checked' : '' ?>
                                   title="<?= $showAll ? 'Delete this student for good' : 'Remove from this class (they stay in your list)' ?>"></td>
                    </tr>
                <?php endforeach ?>
                <?php if (!$showAll): ?>
                    <tr class="new-row">
                        <td><input name="new[first_name]" value="<?= e($new['first_name']) ?>" placeholder="New student…"></td>
                        <td><input name="new[last_name]" value="<?= e($new['last_name']) ?>"></td>
                        <td class="wide"><input name="new[note]" value="<?= e($new['note']) ?>"></td>
                        <td></td><td></td>
                    </tr>
                <?php endif ?>
            </tbody>
        </table>
        <?php if (!$showAll): ?>
            <p class="muted small">Removing a student only takes them out of this class. They stay in your list (see <em>All students</em>).</p>
        <?php endif ?>
        <div class="buttons">
            <button name="action" value="save" class="primary"
                <?= $showAll ? 'onclick="return !this.form.querySelector(\'[name$=&quot;[remove]&quot;]:checked\') || confirm(\'Delete the ticked students for good?\')"' : '' ?>>Save students</button>
        </div>
    </form>

    <?php if (!$showAll && $others): ?>
        <form method="post" class="card">
            <h2>Add an existing student</h2>
            <p class="muted">Someone already in your list, e.g. from another class.</p>
            <div class="inline-field">
                <select name="student_id" aria-label="Student">
                    <?php foreach ($others as $s): ?>
                        <option value="<?= (int) $s['id'] ?>"><?= e(trim($s['last_name'] . ', ' . $s['first_name'], ', ')) ?><?= $s['classes'] !== '' ? ' (' . e($s['classes']) . ')' : '' ?></option>
                    <?php endforeach ?>
                </select>
                <button name="action" value="add_existing" class="primary">Add to <?= e($class['name']) ?></button>
            </div>
        </form>
    <?php endif ?>

    <?php if (!$showAll): ?>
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

<?php endif ?>
