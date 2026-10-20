<h1>Classes</h1>

<?php if ($classes): ?>
    <div class="card">
        <table class="table">
            <thead>
                <tr><th></th><th>Name</th><th>Subject</th><th>Year</th><th>Room</th><th>Timetable code</th><th>Per week</th><th>Students</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($classes as $c): ?>
                    <tr>
                        <td><span class="swatch" style="background: <?= e(colour_hex($c['colour'])) ?>"></span></td>
                        <td><?= e($c['name']) ?></td>
                        <td><?= e($c['subject']) ?></td>
                        <td><?= e($c['year_group']) ?></td>
                        <td><?= e($c['room']) ?></td>
                        <td><?= e($c['tt_code']) ?></td>
                        <td><?= (int) $c['lessons_per_week'] ?></td>
                        <td><a href="<?= e(url('students', ['class' => $c['id']])) ?>"><?= (int) $c['student_count'] ?></a></td>
                        <td><a href="<?= e(url('classes', ['edit' => $c['id']])) ?>">Edit</a></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
    </div>
<?php else: ?>
    <p class="muted">No classes yet. Add your first one below.</p>
<?php endif ?>

<?php require __DIR__ . '/_errors.php' ?>

<form method="post" class="card" id="class-form">
    <h2><?= $form['id'] ? 'Edit ' . e($form['name']) : 'Add a class' ?></h2>
    <input type="hidden" name="id" value="<?= e((string) $form['id']) ?>">

    <div class="fields">
        <label>Name <input name="name" value="<?= e($form['name']) ?>" required placeholder="e.g. 2nd Year Coding"></label>
        <label>Subject <input name="subject" value="<?= e($form['subject']) ?>" placeholder="e.g. Coding"></label>
        <label>Year group
            <select name="year_group">
                <option value="">–</option>
                <?php foreach (YEAR_GROUPS as $year): ?>
                    <option <?= $form['year_group'] === $year ? 'selected' : '' ?>><?= e($year) ?></option>
                <?php endforeach ?>
                <?php if ($form['year_group'] !== '' && !in_array($form['year_group'], YEAR_GROUPS, true)): ?>
                    <option selected><?= e($form['year_group']) ?></option>
                <?php endif ?>
            </select>
        </label>
        <label>Room <input name="room" value="<?= e($form['room']) ?>"></label>
        <label>Timetable code <input name="tt_code" value="<?= e($form['tt_code']) ?>" placeholder="e.g. 2Cod C"></label>
    </div>

    <fieldset class="colours">
        <legend>Colour</legend>
        <?php foreach (colours() as $slug => $colour): ?>
            <label class="colour-choice">
                <input type="radio" name="colour" value="<?= e($slug) ?>" <?= $form['colour'] === $slug ? 'checked' : '' ?> aria-label="Colour <?= e($colour['hex']) ?>">
                <span class="swatch" style="background: <?= e($colour['hex']) ?>"></span>
            </label>
        <?php endforeach ?>
        <a class="small" href="<?= e(url('settings')) ?>#colours">Edit colours</a>
    </fieldset>

    <div class="buttons">
        <button class="primary"><?= $form['id'] ? 'Save changes' : 'Add class' ?></button>
        <?php if ($form['id']): ?>
            <a class="button" href="<?= e(url('classes')) ?>">Cancel</a>
            <button name="action" value="delete" class="danger"
                    onclick="return confirm('Delete this class?')">Delete</button>
        <?php endif ?>
    </div>
</form>
