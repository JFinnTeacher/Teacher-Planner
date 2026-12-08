<?php if ($editing): ?>
    <div class="page-head">
        <h1><span class="swatch big" style="background: <?= e(colour_hex($form['colour'])) ?>"></span> <?= e($form['name']) ?></h1>
    </div>
    <p><a href="<?= e(url('classes')) ?>">‹ All classes</a> · <a href="<?= e(url('students', ['class' => $editing])) ?>">Open <?= e($form['name']) ?>'s records</a></p>
<?php else: ?>
<h1>Classes</h1>

<?php if ($classes): ?>
    <form method="post" class="card" id="class-order">
        <p class="muted small">
            Drag a class up or down to change the order, then Save order. Classes are listed in this order everywhere.
            <?= $customOrder ? '' : 'For now they\'re in school order (year group, then name).' ?>
        </p>
        <table class="table">
            <thead>
                <tr><th></th><th></th><th>Name</th><th>Subject</th><th>Year</th><th>Class code</th><th>Students</th><th></th></tr>
            </thead>
            <tbody>
                <?php foreach ($classes as $c): ?>
                    <tr draggable="true">
                        <td class="drag-handle" title="Drag to reorder" aria-hidden="true">⠿<input type="hidden" name="order[]" value="<?= (int) $c['id'] ?>"></td>
                        <td><span class="swatch" style="background: <?= e(colour_hex($c['colour'])) ?>"></span></td>
                        <td><?= e($c['name']) ?></td>
                        <td><?= e($c['subject']) ?></td>
                        <td><?= e($c['year_group']) ?></td>
                        <td><?= e($c['tt_code']) ?></td>
                        <td><?= (int) $c['student_count'] ?></td>
                        <td><a href="<?= e(url('classes', ['edit' => $c['id']])) ?>">Edit class and students</a></td>
                    </tr>
                <?php endforeach ?>
            </tbody>
        </table>
        <div class="buttons">
            <button class="primary" name="action" value="order" id="save-order" hidden>Save order</button>
            <?php if ($customOrder): ?>
                <button name="action" value="reset_order"
                        onclick="return confirm('Go back to school order (year group, then name)?')">Back to school order</button>
            <?php endif ?>
        </div>
    </form>

    <script>
        // Drag rows to reorder. Each row carries a hidden order[] input, so the form sends the ids in
        // their new order. Save order appears once something has moved.
        (function () {
            var tbody = document.querySelector('#class-order tbody');
            var saveButton = document.getElementById('save-order');
            var dragging = null;
            tbody.addEventListener('dragstart', function (event) {
                dragging = event.target.closest('tr');
                dragging.classList.add('dragging');
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', '');  // Firefox needs some data to start a drag
            });
            tbody.addEventListener('dragover', function (event) {
                if (!dragging) return;
                event.preventDefault();
                var row = event.target.closest('tr');
                if (!row || row === dragging) return;
                // Drop above the row when over its top half, below it when over its bottom half.
                var box = row.getBoundingClientRect();
                var after = event.clientY > box.top + box.height / 2;
                tbody.insertBefore(dragging, after ? row.nextSibling : row);
            });
            tbody.addEventListener('drop', function (event) { event.preventDefault(); });
            tbody.addEventListener('dragend', function () {
                dragging.classList.remove('dragging');
                dragging = null;
                saveButton.hidden = false;
            });
        })();
    </script>
<?php else: ?>
    <p class="muted">No classes yet. Add your first one below.</p>
<?php endif ?>
<?php endif ?>

<?php require __DIR__ . '/_errors.php' ?>

<form method="post" class="card" id="class-form">
    <h2><?= $form['id'] ? 'Class details' : 'Add a class' ?></h2>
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
        <label>Class code <input name="tt_code" value="<?= e($form['tt_code']) ?>" placeholder="e.g. 2Cod C"></label>
    </div>

    <fieldset class="colours">
        <legend>Colour</legend>
        <?php foreach (colours() as $slug => $colour): ?>
            <label class="colour-choice">
                <input type="radio" name="colour" value="<?= e($slug) ?>" <?= $form['colour'] === $slug ? 'checked' : '' ?> aria-label="<?= e($colour['name']) ?>">
                <span class="swatch" title="<?= e($colour['name']) ?>" style="background: <?= e($colour['hex']) ?>"></span>
            </label>
        <?php endforeach ?>
        <a class="small" href="<?= e(url('settings')) ?>#colours">Edit colours</a>
    </fieldset>

    <div class="buttons">
        <button class="primary"><?= $form['id'] ? 'Save details' : 'Add class' ?></button>
        <?php if ($form['id']): ?>
            <a class="button" href="<?= e(url('classes')) ?>">Cancel</a>
            <button name="action" value="delete" class="danger"
                    onclick="return confirm('Delete this class?')">Delete</button>
        <?php endif ?>
    </div>
</form>

<?php if ($editing) require __DIR__ . '/_class_students_setup.php' ?>
